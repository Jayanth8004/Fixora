// Keep example text relevant without replacing the customer's own description.
function updateDescriptionExample() {
    const examples = {
        Plumbing: 'e.g. Replace a leaking tap',
        Electrical: 'e.g. Repair a faulty light switch',
        Cleaning: 'e.g. Clean kitchen floors and surfaces',
        Painting: 'e.g. Touch up peeling paint on a bedroom wall'
    };
    $('[name=note]').attr('placeholder', examples[$('[name=service]').val()] || 'Describe the work you need');
}
$('[name=service]').on('change', updateDescriptionExample);
updateDescriptionExample();

function quote() {
    const rate = Number($('[name=service] :selected').data('rate'));
    const units = Number($('[name=units]').val());
    $('#estimate').text(Number.isInteger(units) && units >= 1 && units <= 4 ?
        'Estimate · ₹' + rate + ' × ' + units + ' = ₹' + rate * units : 'Choose 1 to 4 tasks.');
}
$('[name=service],[name=units]').on('input change', quote);
quote();

// Show/hide the optional form section with jQuery. Without JS it stays visible.
const noteButton = $('#toggle-note');
if (noteButton.length) {
    noteButton.prop('hidden', false);
    if (!$('[name=note]').val()) $('#task-note').hide();
    function noteLabel() {
        const visible = $('#task-note').is(':visible');
        noteButton.attr('aria-expanded', String(visible)).text(visible ? 'Hide task description' : 'Add task description (optional)');
    }
    noteLabel();
    noteButton.on('click', function () {
        $('#task-note').toggle();
        noteLabel();
    });
}

function remainingBalance() {
    const field = $('[name=amount]');
    if (!field.length) return;
    const value = field.val();
    const balance = Number(field.attr('data-balance'));
    const amount = Math.round(Number(value) * 100);
    const valid = /^[0-9]{1,8}(\.[0-9]{1,2})?$/.test(value) && amount > 0 && amount <= balance;
    field[0].setCustomValidity(valid ? '' : 'Enter an amount greater than zero and no more than the remaining balance, with up to two decimal places.');
    $('#remaining').text(valid ? 'Balance after this payment: ₹' + ((balance - amount) / 100).toFixed(2) : 'Enter a valid amount up to ₹' + (balance / 100).toFixed(2));
}
$('[name=amount]').on('input change', remainingBalance);
remainingBalance();

$('form').on('submit', function (event) {
    $(this).find('input[required]').each(function () { this.value = this.value.trim(); });
    const action = this.elements.action.value;
    remainingBalance();
    if (!this.reportValidity() ||
        (action === 'cancel' && !confirm('Cancel this unpaid request?')) ||
        (action === 'pay' && !confirm('Record this simulated payment? No money will be transferred.'))) {
        event.preventDefault();
    }
});

// Accessible jQuery tabs; both panels remain readable if JavaScript is disabled.
const tabs = $('.record-tabs a');
if (tabs.length) {
    $('.record-tabs').attr('role', 'tablist');
    tabs.attr('role', 'tab');
    $('.record-panel').attr({role: 'tabpanel', tabindex: '0'});
    function showTab(hash) {
        if (hash !== '#booking-summary' && hash !== '#payment-history') hash = '#booking-summary';
        $('.record-panel').hide();
        $(hash).show();
        tabs.each(function () {
            const active = $(this).attr('href') === hash;
            $(this).attr({'aria-selected': String(active), tabindex: active ? '0' : '-1', 'aria-controls': $(this).attr('href').slice(1)});
        });
    }
    tabs.on('click', function (event) {
        event.preventDefault();
        const hash = $(this).attr('href');
        history.replaceState(null, '', hash);
        showTab(hash);
    }).on('keydown', function (event) {
        let next = tabs.index(this);
        if (event.key === 'ArrowRight') next = (next + 1) % tabs.length;
        else if (event.key === 'ArrowLeft') next = (next + tabs.length - 1) % tabs.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = tabs.length - 1;
        else if (event.key === ' ') { event.preventDefault(); $(this).trigger('click'); return; }
        else return;
        event.preventDefault();
        tabs.eq(next).trigger('focus').trigger('click');
    });
    showTab(location.hash);
    $(window).on('hashchange', () => showTab(location.hash));
}
$('#refresh').on('click', function () {
    const record = $('.booking-record');
    $.getJSON('?summary=1').done(function (data) {
        if (!data || data.status !== record.attr('data-status') || data.paid !== record.attr('data-paid') || data.due !== record.attr('data-due') || data.payments !== Number(record.attr('data-payments'))) {
            location.reload();
        } else {
            $('#live').text(data.status + ' · ₹' + data.paid + ' paid · ₹' + data.due + ' remaining').hide().fadeIn();
        }
    }).fail(() => $('#live').text('Unable to refresh. Please try again.'));
});
$('#print').on('click', function () {
    $('body').addClass('printing-receipt');
    window.print();
});
$(window).on('afterprint', () => $('body').removeClass('printing-receipt'));
