<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Fixora · <?=(['home'=>'Home services','book'=>'Book a service','track'=>'Track booking','profile'=>'Profile','details'=>'Booking details','pay'=>'Payment'][$page] ?? 'Home services')?></title><link rel="stylesheet" href="style.css"></head><body>
<header><nav><a class="logo" href="?p=home"><svg viewBox="0 0 40 40" width="36"><rect width="40" height="40" rx="12" fill="#ffce50"/><path d="M8 20L20 9l12 11M14 30V19h12m-12 6h8" fill="none" stroke="#163635" stroke-width="4"/></svg>Fixora</a>
<?php foreach(['home'=>'Home','book'=>'Book a service','track'=>'Track booking'] as $key=>$text):?><a class="<?=$page===$key?'active':''?>" href="?p=<?=$key?>"><?=$text?></a><?php endforeach;?>
<?php if($r):?><a class="pill" href="?p=details"><?=refNo($id)?> ↗</a><?php endif;?></nav></header>
<main>
<?php if($notice||$error):?><p role="alert" class="<?=$error?'alert-error':'alert-success'?>"><?=h($error?:$notice)?></p><?php endif;?>
<?php if($page==='home'):?>
<section class="hero"><div><small>HOME SERVICES &nbsp; / &nbsp; BENGALURU</small>
<h1>Small fixes.<br><i>Happier homes.</i></h1><p>Choose a service, see the price and pick a time.</p>
<a class="btn" href="?p=book">Book a service &nbsp; →</a> <a class="light" href="?p=track">Track booking</a></div>
<svg class="house" viewBox="0 0 450 340" aria-hidden="true">
<circle cx="231" cy="174" r="147" fill="#30716a"/><circle cx="342" cy="83" r="46" fill="#ffce50"/>
<path d="M23 301Q121 206 232 265T443 301" fill="#75bba2"/>
<path fill="#ffc7a0" d="M114 143h250v151H114z"/><path fill="#ffede0" d="M80 294V152l92-90 93 90v142Z"/>
<path fill="#e97c51" d="M167 58h145l87 102H258Z"/><path stroke="#ffb189" stroke-width="5" d="M205 62l82 95m-46-95 82 95m-45-95 82 95"/>
<path d="M58 165L172 53l111 112" fill="none" stroke="#ff9763" stroke-width="20" stroke-linejoin="round"/>
<path fill="#174946" d="M140 294v-76a32 32 0 0 1 64 0v76M287 192h54v61h-54Z"/><circle cx="172" cy="136" r="23" fill="#7fc4bc" stroke="#174946" stroke-width="7"/>
<path stroke="#ffebbe" stroke-width="4" d="M314 192v61m-27-31h54"/><circle cx="190" cy="248" r="4" fill="#ffce50"/>
<g fill="#84c697"><circle cx="71" cy="249" r="34"/><circle cx="103" cy="272" r="24"/><circle cx="372" cy="272" r="26"/></g>
<path d="M32 296h386M126 307h95" stroke="#fbe9b6" stroke-width="7" stroke-linecap="round"/>
<path d="M68 49l6 22 22 6-22 6-6 22-6-22-22-6 22-6zm327 125 4 15 15 4-15 4-4 15-4-15-15-4 15-4z" fill="#fff4cb"/></svg></section>
<?php if($r):?><div class="strip"><b><?=refNo($id)?> · <?=h($r['service'])?></b><span><?=h($r['status'])?> · Total ₹<?=money($total)?> · Paid ₹<?=money($paid)?> · Balance ₹<?=money($due)?></span><a href="?p=details">View booking →</a></div><?php endif;?>
<h2>What needs fixing?</h2><div class="grid">
<?php $tileFx=[
 'Plumbing'=>'<span class="fx-water"><svg class="fx-wave" viewBox="0 0 240 48" preserveAspectRatio="none"><path d="M0 24 Q30 10 60 24 T120 24 T180 24 T240 24 V48 H0 Z"/></svg></span>',
 'Electrical'=>'<svg class="fx-circuit" viewBox="0 0 240 36" preserveAspectRatio="none"><path class="fx-trace" d="M0 12 H138 L150 24 H192 L202 14 H240"/><path class="fx-pulse" pathLength="100" d="M0 12 H138 L150 24 H192 L202 14 H240"/></svg>',
 'Cleaning'=>'<span class="fx-wipe"></span>',
 'Painting'=>'<span class="fx-paint-coat"></span>',
];?>
<?php foreach($catalog as $s=>[$price,$info,$icon]):?><a class="tile tile-<?=strtolower($s)?>" href="?p=book&amp;service=<?=$s?>"><span class="tile-fx" aria-hidden="true"><?=$tileFx[$s]??''?></span><span class="icon-badge" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="<?=$icon?>"/></svg></span><h3><?=$s?></h3><p><?=$info?></p><strong>₹<?=$price?> / task</strong><span class="tile-arrow" aria-hidden="true">↗</span></a><?php endforeach;?></div>
<?php elseif($page==='track'):?>
<section class="box"><small>BOOKING LOOKUP</small><h2>Track your booking</h2><p>Use the reference on your request and the mobile number you entered.</p>
<?php startForm('track');?><label>Booking reference<input name="reference" required placeholder="FX001" maxlength="12" value="<?=h(old('reference'))?>"></label><label>Mobile number<input type="tel" required name="mobile" pattern="[6-9][0-9]{9}" maxlength="10" value="<?=h(old('mobile'))?>"></label><button>Find booking →</button></form></section>
<?php elseif($page==='book'||$page==='profile'):?>
<section class="box"><small><?=$page==='book'?'NEW REQUEST':refNo($id)?></small><h2><?=$page==='book'?'Book a service':'Edit contact details'?></h2>
<?php startForm($page);if($page==='book'):?>
<label>Service<select name="service" required><?php foreach($catalog as $s=>$item):?><option data-rate="<?=$item[0]?>" <?=old('service',is_string($_GET['service']??null)?$_GET['service']:'')===$s?'selected':''?>><?=$s?></option><?php endforeach;?></select></label>
<label>Tasks in this visit<input type="number" min="1" max="4" required name="units" value="<?=h(old('units','1'))?>"></label>
<label>Preferred date<input required type="date" name="visit" value="<?=h(old('visit'))?>" min="<?=date('Y-m-d',strtotime('tomorrow'))?>"></label>
<label>Time slot<select name="slot"><?php foreach($slots as $slot):?><option <?=old('slot')===$slot?'selected':''?>><?=h($slot)?></option><?php endforeach;?></select></label>
<button type="button" id="toggle-note" class="link wide" aria-controls="task-note" aria-expanded="true" hidden>Hide task description</button>
<label class="wide" id="task-note">Task description (optional)<input maxlength="300" name="note" value="<?=h(old('note'))?>" placeholder="Describe the work you need"></label>
<?php endif;contacts($page==='book'?[]:$r);?>
<?php if($page==='book'):?><output id="estimate" class="wide" aria-live="polite"></output><?php endif;?>
<button><?=$page==='book'?'Submit request →':'Save changes'?></button></form></section>
<?php else:?>
<section class="box booking-record" data-status="<?=h($r['status'])?>" data-paid="<?=money($paid)?>" data-due="<?=money($due)?>" data-payments="<?=count($payments)?>">
<small>BOOKING &nbsp; / &nbsp; <?=refNo($id)?></small>
<h2><?=h($r['service'])?> <span class="tag"><?=h($r['status'])?></span></h2>
<?php if($page==='pay'):?>
<h3>Simulated payment</h3>
<p>Pay all or part of your service charge. Your booking is confirmed when the full amount is paid. No money will be transferred.</p>
<table><caption>Payment summary</caption><tr><th>Total</th><th>Paid</th><th>Balance</th></tr><tr><td>₹<?=money($total)?></td><td>₹<?=money($paid)?></td><td>₹<?=money($due)?></td></tr></table>
<?php startForm('pay');?>
<label>Payment amount (₹)<input name="amount" type="number" required min="0.01" step="0.01" max="<?=money($due)?>" data-balance="<?=$due?>" value="<?=h(old('amount',money($due)))?>"></label>
<label>Payment method<select name="method" required><option value="">Choose a method</option><?php foreach($methods as $method):?><option <?=old('method')===$method?'selected':''?>><?=h($method)?></option><?php endforeach;?></select></label>
<output id="remaining" class="wide" aria-live="polite">Current balance: ₹<?=money($due)?></output>
<button>Record simulated payment</button><a href="?p=details">Back to booking</a></form>
<?php else:?>
<div class="record-tabs" aria-label="Booking sections">
<a id="summary-tab" href="#booking-summary">Booking summary</a>
<a id="payments-tab" href="#payment-history">Payments &amp; receipts (<?=count($payments)?>)</a>
</div>
<div id="booking-summary" class="record-panel" aria-labelledby="summary-tab">
<h3>Booking summary</h3>
<p><?=h($r['visit'].' · '.$r['slot'])?></p>
<?php if($r['note']!==''):?><p><?=h($r['note'])?></p><?php endif;?>
<p><?=h($r['name'].' · '.$r['mobile'].' · '.$r['email'])?><br><?=h($r['address'])?></p>
<table><caption>Service charges</caption><tr><th>Tasks</th><th>Total</th><th>Paid</th><th>Balance</th></tr><tr><td><?=(int)$r['units']?> × ₹<?=money(paise($r['rate']))?></td><td>₹<?=money($total)?></td><td>₹<?=money($paid)?></td><td>₹<?=money($due)?></td></tr></table>
<?php if($r['status']==='Cancelled'):?><p>This request was cancelled before payment. No payment is due.</p>
<?php elseif($paid>0&&$due>0):?><p>Part payment received. Pay the balance of ₹<?=money($due)?> to confirm your booking. Cancellation is unavailable after a payment.</p>
<?php elseif($due===0):?><p>Fully paid. Your booking is confirmed.</p>
<?php else:?><p>Payment is pending. You can pay in parts or pay the full amount.</p><?php endif;?>
</div>
<div id="payment-history" class="record-panel" aria-labelledby="payments-tab">
<h3>Payment history</h3>
<?php if(!$payments):?><p>No payments have been recorded for this booking.</p><?php else:?>
<div class="table-scroll"><table><caption>Simulated payments for <?=refNo($id)?></caption><thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Amount</th></tr></thead><tbody>
<?php foreach($payments as $payment):?><tr><td><a href="?p=details&amp;receipt=<?=(int)$payment['id']?>#payment-history">R-<?=(int)$payment['id']?></a></td><td><?=h($payment['paid_at'])?></td><td><?=h($payment['method'])?></td><td>₹<?=money(paise($payment['amount']))?></td></tr><?php endforeach;?>
</tbody></table></div>
<?php if($receipt):?>
<article class="receipt" id="receipt">
<h3>Fixora · Demo receipt R-<?=(int)$receipt['id']?></h3>
<p>Booking <?=refNo($id)?> · <?=h($r['service'])?><br>Customer: <?=h($r['name'])?></p>
<p>Payment date: <?=h($receipt['paid_at'])?><br>Method: <?=h($receipt['method'])?><br><strong>Amount received: ₹<?=money(paise($receipt['amount']))?></strong></p>
<p>Simulated payment only. No money was transferred.</p>
<button type="button" id="print">Print this receipt</button>
</article><?php endif;?>
<?php endif;?>
</div>
<div class="actions">
<?php if($canPay):?><a class="btn" href="?p=pay">Simulate payment →</a><?php endif;?>
<a href="?p=profile">Edit contact details</a>
<?php if($canCancel):?><?php startForm('cancel');?><button class="link">Cancel request</button></form><?php endif;?>
<button type="button" id="refresh" class="link">Refresh status</button>
<?php startForm('close');?><button class="link">Close record</button></form>
</div><p id="live" aria-live="polite"></p>
<?php endif;?></section><?php endif;?>
<footer>Fixora &nbsp; · &nbsp; Home services &nbsp; · &nbsp; Use fictional details only. All prices and bookings are simulated.</footer></main>
<script src="jquery.min.js"></script><script src="app.js"></script></body></html>
