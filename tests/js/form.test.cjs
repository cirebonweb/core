const assert = require('node:assert/strict');
const {test} = require('node:test');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(process.env.CRB_FORM_TEST_SOURCE || path.join(__dirname, '../../src/Publish/Public/vendor/js/helper_form.min.js'), 'utf8');

function harness() {
    const alerts = [], requests = [], events = [];
    let refresh = 0, loading = 0, throwAjax = false;
    class Form {
        constructor(elements) { this.elements = elements; this.resetCalls = 0; }
        reset() { this.resetCalls++; for (const input of this.elements) { input.value = input.defaultValue; input.checked = input.defaultChecked; } }
    }
    function wrap(nodes) {
        return {
            ...nodes, length: nodes.length,
            is: selector => selector === 'form' && nodes[0] instanceof Form,
            find: selector => wrap(selector === 'form' ? nodes.flatMap(n => n.forms || []) : selector === 'select.select2-hidden-accessible' ? nodes.flatMap(n => (n.elements || []).filter(i => i.select2)) : []),
            data: key => key === 'validator' ? nodes[0]?.validator : undefined,
            val(value) { if (!arguments.length) return nodes[0]?.value; nodes.forEach(n => n.value = value); return this; },
            each(cb) { nodes.forEach((n,i) => cb.call(n,i,n)); return this; },
            removeClass() { return this; }, remove() { return this; }, next() { return wrap([]); },
            hasClass: name => name === 'select2-hidden-accessible' && !!nodes[0]?.select2,
            trigger(name) { events.push(name); return this; }
        };
    }
    const $ = value => value?.is && value?.find ? value : wrap(Array.isArray(value) ? value : [value]);
    $.extend = (_deep, ...args) => Object.assign(...args);
    $.ajax = options => {
        if (throwAjax) throw new Error('ajax setup');
        const done = [], fail = [], always = [];
        const xhr = {status: 200, responseJSON: null, refresh: 'new-token',
            getResponseHeader: name => name === 'X-Cirebonweb-CSRF-Refresh' ? xhr.refresh : null,
            done(fn) { done.push(fn); return this; }, fail(fn) { fail.push(fn); return this; }, always(fn) { always.push(fn); return this; },
            resolve(response) { done.forEach(fn => fn(response, 'success', xhr)); always.forEach(fn => fn()); },
            reject(status, response, textStatus = 'error', header = 'new-token') { xhr.status = status; xhr.responseJSON = response; xhr.refresh = header; fail.forEach(fn => fn(xhr, textStatus, 'transport')); always.forEach(fn => fn()); }
        };
        requests.push({options,xhr}); return xhr;
    };
    const context = vm.createContext({$, URL, HTMLFormElement: Form, location: {href:'https://app.test/master',origin:'https://app.test'}, document:{querySelector: () => ({dataset:{field:'csrf_test'}})}, Swal:{fire:(...args) => alerts.push(args)}, Beranda:{refreshCsrf:()=>refresh++}, console:{error(){}}});
    vm.runInContext(source + '\n;globalThis.formHelper = CirebonwebForm;', context);
    const helper = context.formHelper;
    helper.showLoading = () => loading++;
    helper.hideLoading = () => loading--;
    return {helper, alerts, requests, events, Form, refresh:()=>refresh, loading:()=>loading, throwAjax:()=>{throwAjax=true;}};
}
const error = messages => ({success:false,messages});
function input(name,type,value,extra={}) { return {name,type,value,defaultValue:'default',checked:false,defaultChecked:false,getAttribute: key => key==='data-skip-reset' && extra.skip ? 'true':null,...extra}; }

test('legacy HTML messages and jqXHR callbacks remain compatible', () => {
    const h=harness(); let before=0,after=0,done=0;
    const xhr=h.helper.Fetch('/save',{},'POST',{before_call:()=>before++,after_call:()=>after++}).done(()=>done++);
    assert.equal(xhr,h.requests[0].xhr); assert.equal(h.loading(),1);
    xhr.resolve(error({nama:'<b>lama</b>',kode:'wajib'}));
    assert.equal(h.alerts[0][0].html,'<b>lama</b><br>wajib'); assert.equal(before,1); assert.equal(after,1); assert.equal(done,1); assert.equal(h.loading(),0);
    h.helper.Fetch('/save').reject(422,error('domain')); assert.match(h.alerts[1][1],/422/);
});
test('structured success and one safe text warning', () => {
    const h=harness();
    h.helper.Fetch('/save',{},'POST',{structured_errors:true}).resolve({success:true});
    assert.equal(h.refresh(),1); assert.equal(h.alerts.length,0); assert.equal(h.loading(),0);
    h.helper.Fetch('/save',{},'POST',{structured_errors:true}).resolve(error({nama:'<img src=x>',nested:{secret:'skip'},kode:'Wajib'}));
    assert.equal(h.alerts.length,1); assert.equal(h.alerts[0][0].text,'<img src=x>\nWajib'); assert.equal('html' in h.alerts[0][0],false);
});
for (const status of [400,404,409,422]) test('structured HTTP '+status+' delivers safe message once', () => {
    const h=harness(); let calls=0;
    const xhr=h.helper.Fetch('/save',{},'POST',{structured_errors:true,after_call:()=>calls++,timeout:300}).fail(()=>calls++);
    assert.equal(h.requests[0].options.timeout,300); assert.equal('structured_errors' in h.requests[0].options,false); assert.equal('after_call' in h.requests[0].options,false);
    xhr.reject(status,error('<b>Konflik</b>')); assert.equal(h.alerts.length,1); assert.equal(h.alerts[0][0].text,'<b>Konflik</b>'); assert.equal(calls,2); assert.equal(h.loading(),0);
});
for (const [name,status,reason,header] of [['403',403,'error',null],['403 refreshed',403,'error','next'],['5xx',503,'error','next'],['timeout',0,'timeout',null],['parsererror',200,'parsererror','next'],['queued abort',0,'csrf-refresh-required',null],['missing refresh',422,'error',null]]) test(name+' does not display domain body or retry', () => {
    const h=harness(); h.helper.Fetch('/save',{},'POST',{structured_errors:true}).reject(status,error('sensitive server body'),reason,header);
    assert.equal(h.alerts.length,1); assert.equal(h.alerts[0][0].icon,'error'); assert.doesNotMatch(h.alerts[0][0].text,/sensitive/); assert.equal(h.requests.length,1); assert.equal(h.loading(),0);
    if (status===503 || reason==='timeout' || name==='missing refresh') assert.match(h.alerts[0][0].text,/belum dapat dipastikan/);
});
test('GET same-origin can display structured error; cross-origin cannot', () => {
    const h=harness(); h.helper.Fetch('/read',{},'GET',{structured_errors:true}).reject(404,error('missing'),'error',null); assert.equal(h.alerts[0][0].text,'missing');
    h.helper.Fetch('https://other.test/read',{},'GET',{structured_errors:true}).reject(404,error('private'),'error',null); assert.doesNotMatch(h.alerts[1][0].text,/private/);
});
test('synchronous failure cleans loading and invokes after callback', () => {
    const h=harness(); let after=0; h.throwAjax(); assert.throws(()=>h.helper.Fetch('/save',{},'POST',{after_call:()=>after++}),/ajax setup/); assert.equal(after,1); assert.equal(h.loading(),0);
});
test('standard reset preserves CSRF and opt-out fields, clears ID and validator', () => {
    const h=harness(), token=input('csrf_test','hidden','fresh'), id=input('id','hidden','42'), name=input('nama','text','edited'), keep=input('parent','hidden','7',{skip:true}), select=input('jenis','select-one','2',{select2:true});
    const f=new h.Form([token,id,name,keep,select]); let reset=0; f.validator={resetForm:()=>reset++}; h.helper.Reset(f,{standard:true});
    assert.equal(token.value,'fresh'); assert.equal(id.value,''); assert.equal(name.value,'default'); assert.equal(keep.value,'7'); assert.equal(reset,1); assert.equal(f.resetCalls,1); assert.deepEqual(h.events,['change.select2']);
    assert.throws(()=>h.helper.Reset({forms:[f,f]},{standard:true}),/tepat satu/);
});
test('Isi only maps allowlisted scalar fields and does not overwrite protected controls', () => {
    const h=harness(), id=input('id','hidden',''), name=input('nama','text','old'), token=input('csrf_test','hidden','fresh'), password=input('password','password',''), extra=input('extra','text','original'), check=input('checked','checkbox','1'), select=input('jenis','select-one','1',{select2:true}), disabled=input('disabled','text','old',{disabled:true}), dup1=input('dup','text','a'),dup2=input('dup','text','b');
    const f=new h.Form([id,name,token,password,extra,check,select,disabled,dup1,dup2]);
    h.helper.Isi(f,{id:42,nama:null,csrf_test:'bad',password:'bad',extra:'bad',checked:1,jenis:2,disabled:'bad',dup:'bad'},['id','nama','csrf_test','password','checked','jenis','disabled','dup']);
    assert.deepEqual(f.elements.map(i=>i.value),['42','','fresh','','original','1','2','old','a','b']); assert.deepEqual(h.events,['change.select2']);
    assert.throws(()=>h.helper.Isi(f,{},null),/daftar field/);
});
