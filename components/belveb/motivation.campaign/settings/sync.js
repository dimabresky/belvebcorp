function OnMotivationCrmSync(params) {
    var button = document.createElement('input');
    var note = document.createElement('div');
    button.type = 'button';
    button.value = params.data || 'Обновить списки из Битрикс24';
    note.style.marginTop = '6px';
    params.oCont.appendChild(button);
    params.oCont.appendChild(note);
    button.onclick = function () {
        var elements = params.getElements() || {};
        var webhook = elements.CRM_REST ? elements.CRM_REST.value : '';
        var entityTypeId = elements.CRM_ENTITY_TYPE_ID ? elements.CRM_ENTITY_TYPE_ID.value : '';
        button.disabled = true;
        note.textContent = '';
        BX.ajax.runComponentAction('belveb:motivation.campaign', 'sync', {
            mode: 'class',
            data: {
                webhook: webhook,
                entityTypeId: entityTypeId
            }
        }).then(function (response) {
            var counts = response.data && response.data.counts ? response.data.counts : {};
            button.disabled = false;
            note.textContent = 'Списки обновлены. Подразделения: ' + (counts.employee_department || 0)
                + ', сегменты: ' + (counts.client_segment || 0)
                + ', продукты: ' + (counts.product || 0)
                + ', офисы: ' + (counts.office || 0) + '.';
        }, function (response) {
            var message = response && response.errors && response.errors[0] ? response.errors[0].message : '';
            button.disabled = false;
            note.textContent = message;
        });
    };
}
