/*!
 * CirebonWeb (https://cirebonweb.com)
 * Copyright (c) 2023-2026 CirebonWeb
 * Licensed under MIT (https://opensource.org/licenses/MIT)
 */

// Fungsi berikut dipanggil dari inline onclick/onchange pada HTML
// (tombol edit, dropdown status, ikon lihat password) yang dievaluasi
// di global scope, sehingga wajib diekspos ke window karena file ini
// dibungkus document.addEventListener('DOMContentLoaded', ...).
window.simpan = simpan;
window.cekpwd = cekpwd;
window.updateStatus = updateStatus;

const $statContainer = $(".statContainer"),
    $tabelData = $("#tabelData"),
    $formData = $("#formData"),
    $modalDiv = $("#modal-div"),
    formCek = canModifyUsers ? CirebonwebForm.Cek($formData) : null;

let currentPostUrl = "";
let defaultCanManageGroup = !$formData.find("#group").prop("disabled");
let defaultGroupOptions = {};
$formData.find("#group option").each(function () {
    if (this.value) {
        defaultGroupOptions[this.value] = $(this).text();
    }
});

function normalisasiGrupTerpilih(selectedGroup) {
    if (Array.isArray(selectedGroup)) {
        return selectedGroup.filter(function (group) { return typeof group === "string" && group !== ""; });
    }
    if (typeof selectedGroup === "string" && selectedGroup !== "") {
        return selectedGroup.split(",").map(function (group) { return group.trim(); }).filter(Boolean);
    }
    return [];
}

function normalisasiOpsiGrup(groups) {
    if (Array.isArray(groups)) {
        const options = {};
        groups.forEach(function (group) {
            if (typeof group === "string" && group !== "") {
                options[group] = group;
            } else if (group && typeof group === "object" && typeof group.key === "string") {
                options[group.key] = typeof group.title === "string" ? group.title : group.key;
            }
        });
        return options;
    }

    if (groups && typeof groups === "object") {
        const options = {};
        Object.keys(groups).forEach(function (key) {
            const value = groups[key];
            if (typeof value === "string") {
                options[key] = value;
            } else if (value && typeof value === "object" && typeof value.title === "string") {
                options[key] = value.title;
            }
        });
        return options;
    }

    return {};
}

function initSelectGrup() {
    const $group = $formData.find("#group");
    if ($.fn.select2 && !$group.hasClass("select2-hidden-accessible")) {
        $group.select2({
            dropdownParent: $modalDiv,
            width: "100%",
            // placeholder: $group.data("placeholder") || "Pilih hak akses pengguna",
            allowClear: true
        });
    }
}

function isiPilihanGrup(groups, selectedGroup) {
    const $group = $formData.find("#group");
    const options = normalisasiOpsiGrup(groups);
    const keys = Object.keys(options);
    const selected = normalisasiGrupTerpilih(selectedGroup);

    $group.prop("multiple", true).attr("name", "group[]");
    $group.empty();
    keys.forEach(function (key) {
        $group.append($('<option>', { value: key, text: options[key] }));
    });
    $group.val(selected);
    if ($.fn.select2 && $group.hasClass("select2-hidden-accessible")) {
        $group.trigger("change.select2");
    } else {
        $group.trigger("change");
    }
}

function aturFieldGrup(canEdit, selectedGroup, groups) {
    const $group = $formData.find("#group");
    const $help = $formData.find("#groupHelp");
    let options = normalisasiOpsiGrup(groups);
    const selected = normalisasiGrupTerpilih(selectedGroup);

    if (Object.keys(options).length === 0) {
        selected.forEach(function (key) { options[key] = key; });
    }

    initSelectGrup();
    isiPilihanGrup(options, selectedGroup);
    $group.prop("disabled", !canEdit);
    if ($.fn.select2 && $group.hasClass("select2-hidden-accessible")) {
        $group.trigger("change.select2");
    }
    $help.text(canEdit ? "Pilih satu atau lebih hak akses pengguna." : "Hak akses tidak dapat diubah dengan akun ini.");
}

let groupState = null;
let dialogRequest = 0;
let saving = false;
const $btnSubmit = $formData.find('#btnSubmit');
const $modalTitle = $modalDiv.find('.modal-title');

function resetDialog() {
    currentPostUrl = '';
    groupState = null;
    $formData[0].reset();
    $formData.find('.passwd').attr('type', 'password');
    $formData.find('.ikon').html('<i class="bi bi-eye-fill"></i>');
    $formData.data('validator')?.resetForm();
    $formData.find('#groupTarget').text('');
    $btnSubmit.prop('disabled', true);
    aturFieldGrup(defaultCanManageGroup, [], defaultGroupOptions);
}

// Form Submit (Insert/Update)
function simpan(id) {
    if (!$formData.length || saving || (!(id > 0) && !canModifyUsers)) return;
    const request = ++dialogRequest;
    resetDialog();

    // Tentukan URL POST: Simpan atau Update
    if (id > 0) {
        CirebonwebForm.Fetch(CrbMenu.url("vendor.user-list", "get-id"), { id }, "POST", {}).done(function (response) {
            if (request !== dialogRequest || !response.success) return;
            const data = response.data;
            if (!canModifyUsers && (!data.can_edit_group || !/^[0-9a-f]{64}$/.test(data.group_state ?? ''))) return;
            groupState = data.group_state ?? null;

            $modalTitle.text(canModifyUsers ? 'Edit Data' : 'Ubah grup');
            $btnSubmit.text(canModifyUsers ? 'Update' : 'Simpan grup').prop('disabled', false);
            currentPostUrl = CrbMenu.url("vendor.user-list", canModifyUsers ? "update" : "update-grup");

            $formData.find("#id").val(data.id);
            $formData.find("#username").val(data.username);
            $formData.find('#groupTarget').text(data.username);
            $formData.find("#email").val(data.secret);
            $formData.find("#password, #password_confirm").val("");
            $formData.find("#username, #email, #password, #password_confirm").prop("disabled", !canModifyUsers);
            aturFieldGrup(!!data.can_edit_group, data.groups || data.group || "", data.group_options || []);
            $modalDiv.modal("show");
        });
    } else {
        $modalTitle.text("Tambah Data");
        $btnSubmit.text("Simpan").prop('disabled', false);
        currentPostUrl = CrbMenu.url("vendor.user-list", "simpan");
        $formData.find("#id").val("");
        $formData.find("#password, #password_confirm").val("");
        aturFieldGrup(defaultCanManageGroup, [], defaultGroupOptions);
        $modalDiv.modal("show");
    }

}

if ($formData.length) {
    $formData.validate($.extend(CirebonwebForm.Validasi(), {
        // Select2 hides the native select; validate it when it is enabled.
        ...(canModifyUsers ? {} : { ignore: ':hidden:not(#group)' }),
        rules: canModifyUsers ? {
            username: { required: true, minlength: 3, maxlength: 30 },
            email: { required: true, customEmail: true },
            password: {
                // Wajib diisi hanya saat mode Simpan (#id kosong/0)
                required: function () {
                    let valId = $("#id").val();
                    return valId === "" || valId === "0" || valId === null;
                },
                minlength: 8
            },
            password_confirm: {
                // Wajib diisi jika field password terisi
                required: function () {
                    return $("#password").val().length > 0;
                },
                equalTo: "#password"
            }
        } : { 'group[]': { required: true } },
        submitHandler: function () {
            if (!currentPostUrl || saving || (formCek && !formCek.isChanged())) return false;

            const groups = $formData.find('#group').val();
            if (!canModifyUsers && (!groupState || !groups?.length)) return false;
            const fields = canModifyUsers ? $formData.serializeArray() : [
                {name: 'id', value: $formData.find('#id').val()},
                {name: 'group_state', value: groupState},
                ...groups.map(value => ({name: 'group[]', value}))
            ];
            const label = $btnSubmit.text();
            saving = true;
            CirebonwebForm.Fetch(currentPostUrl, fields, "POST", {
                before_call: function () {
                    $btnSubmit.attr("disabled", true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Loading...');
                }
            })
                .done(function (response) {
                    if (!response.success) return;
                    saving = false;
                    $modalDiv.modal("hide");
                    CirebonwebForm.Sukses(response.messages).then(() => {
                        $tabelData.DataTable().ajax.reload(null, false);
                        $statContainer.CirebonwebStat("refresh");
                    });
                })
                .fail(function (xhr) {
                    if (!canModifyUsers && (xhr.status === 403 || xhr.status === 409)) {
                        saving = false;
                        $modalDiv.modal('hide');
                        $tabelData.DataTable().ajax.reload(null, false);
                    }
                })
                .always(function () {
                    saving = false;
                    $btnSubmit.prop('disabled', !currentPostUrl).text(label);
                });
            return false;
        }
    }));
}

function cekpwd() {
    "password" === $(".passwd").get(0).type
        ? ($(".ikon").html('<i class="bi bi-eye-slash-fill"></i>'),
            $("#password, #password_confirm").each(function () {
                this.type = "text";
            }))
        : ($(".ikon").html('<i class="bi bi-eye-fill"></i>'),
            $("#password, #password_confirm").each(function () {
                this.type = "password";
            }));
}

function updateStatus(select, iduser) {
    if (!canModifyUsers && !canEditAccounts) return;
    const active = select.value;
    CirebonwebForm.Fetch(CrbMenu.url("vendor.user-list", "update-status"), { iduser: iduser, active: active }, "POST", {})
        .done(function (res) {
            res.success
                ? CirebonwebForm.Sukses(res.messages).then(function () { $statContainer.CirebonwebStat("refresh") })
                : $tabelData.DataTable().ajax.reload(null, false);
        })
        .fail(function () {
            $tabelData.DataTable().ajax.reload(null, false);
        });
}


const $accountModal = $('#account-modal');
const $accountForm = $('#account-form');
let accountRequest = 0;
let accountSaving = false;

window.adminAccount = adminAccount;
function adminAccount(id) {
    const editing = id > 0;
    if (!$accountForm.length || accountSaving || (editing ? !canEditAccounts : !canCreateAccounts)) return;
    const request = ++accountRequest;
    $accountForm[0].reset();
    $accountForm.find('[name=id]').val(editing ? id : '');
    $accountForm.find('[name=password], [name=password_confirm]').prop('required', !editing);
    $accountForm.find('#account-group-field').toggle(!editing);
    $accountForm.find('#account-group').prop('disabled', editing);
    $accountModal.find('.modal-title').text(editing ? 'Edit akun' : 'Tambah akun');
    if (!editing) {
        $accountModal.modal('show');
        return;
    }
    CirebonwebForm.Fetch(CrbMenu.url('vendor.user-list', 'get-akun'), { id }, 'POST', {})
        .done(response => {
            if (request !== accountRequest || !response.success) return;
            $accountForm.find('[name=username]').val(response.data.username);
            $accountForm.find('[name=email]').val(response.data.email);
            $accountModal.modal('show');
        });
}

$accountForm.on('submit', function (event) {
    event.preventDefault();
    if (accountSaving || !this.reportValidity()) return;
    const editing = Number($accountForm.find('[name=id]').val()) > 0;
    if (editing ? !canEditAccounts : !canCreateAccounts) return;
    const password = $accountForm.find('[name=password]').val();
    if (password !== $accountForm.find('[name=password_confirm]').val()) {
        $accountForm.find('[name=password_confirm]')[0].setCustomValidity('Konfirmasi password tidak sesuai.');
        this.reportValidity();
        return;
    }
    accountSaving = true;
    const $submit = $accountForm.find('[type=submit]').prop('disabled', true);
    CirebonwebForm.Fetch(CrbMenu.url('vendor.user-list', editing ? 'update' : 'simpan'), $accountForm.serializeArray(), 'POST', {})
        .done(response => {
            if (!response.success) return;
            accountSaving = false;
            $accountModal.modal('hide');
            $tabelData.DataTable().ajax.reload(null, false);
            $statContainer.CirebonwebStat('refresh');
        })
        .fail(xhr => {
            if (xhr.status === 403) {
                accountSaving = false;
                $accountModal.modal('hide');
                $tabelData.DataTable().ajax.reload(null, false);
            }
        })
        .always(() => {
            accountSaving = false;
            $submit.prop('disabled', false);
        });
});
$accountForm.find('[name=password], [name=password_confirm]').on('input', function () {
    $accountForm.find('[name=password_confirm]')[0].setCustomValidity('');
});
$accountModal.on('hide.bs.modal', event => { if (accountSaving) event.preventDefault(); })
    .on('hidden.bs.modal', () => {
        ++accountRequest;
        $accountForm[0].reset();
        $accountForm.find('[name=password_confirm]')[0].setCustomValidity('');
    });

$(function () {
    $statContainer.CirebonwebStat({ endpoint: Lokasi.vendor() + "statistik/user-list" }),
        $tabelData.DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: CrbMenu.url("vendor.user-list", "tabel"),
                type: "POST",
                data: function (d) { (d.filter_active = $("#filter_active").val()) },
            },
            autoWidth: false,
            responsive: true,
            language: { lengthMenu: "_MENU_" },
            search: { return: true },
            dom: "Blfrtip",
            buttons: [
                ...(canModifyUsers ? [{ text: 'Add', action: () => simpan() }] : []),
                ...(canCreateAccounts ? [{ text: 'Tambah akun', action: () => adminAccount() }] : []),
                { extend: "excelHtml5", exportOptions: { columns: ":not(.no-export)" } },
                {
                    text: "Reload",
                    action: function (e, dt, node, config) {
                        dt.search("").draw(),
                            CirebonwebForm.Sukses("Selesai reload tabel ke kondisi awal").then(() => {
                                $("#filter_active").val("").trigger("change");
                                dt.ajax.reload(null, true);
                                $statContainer.CirebonwebStat("refresh")
                            });
                    }
                }
            ],
            columnDefs: [
                { targets: "_all", className: "dt-head-center" },
                { targets: [0, 3, 5, 8], className: "dt-body-center" },
                { targets: [5, 6, 7], render: function (data, type, row) { return CirebonwebFormat.Tanggal(data) } },
                { targets: [3, 8], orderable: false },
                { targets: [9], visible: false },
            ],
        });

    CirebonwebTable.Filter($('#filter_active'));
    $(document).on('change', '#filter_active', () => CirebonwebTable.Reload());

    $modalDiv
        .on('shown.bs.modal', function () { formCek?.resetInitial(); })
        .on('hide.bs.modal', function (event) { if (saving) event.preventDefault(); })
        .on('hidden.bs.modal', function () {
            ++dialogRequest;
            resetDialog();
        });
})
