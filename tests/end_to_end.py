"""Run explicitly: python3 tests/end_to_end.py --write-demo-records
Creates labelled fictional bookings and retains them; never deletes records.
Uses only Python's standard library. Run while local Apache/MySQL are available.
"""
import concurrent.futures
import datetime
import http.cookiejar
import json
import re
import sys
import urllib.parse
import urllib.request
from pathlib import Path

if '--write-demo-records' not in sys.argv:
    raise SystemExit('Pass --write-demo-records to create and retain fictional test bookings.')
BASE = 'http://localhost/fixora/'
checks = 0

def check(ok, label):
    global checks
    if not ok:
        raise AssertionError(label)
    checks += 1
    print('PASS', label)

class Client:
    def __init__(self):
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.page = ''
    def get(self, path=''):
        self.page = self.op.open(BASE + path).read().decode()
        return self.page
    def post(self, action, fields=None, path='?p=details', token=None):
        if token is None:
            token = re.search(r"name=['\"]?token['\"]? value=['\"]([^'\"]+)", self.page).group(1)
        data = {'token':token,'action':action, **(fields or {})}
        self.page = self.op.open(BASE + path, urllib.parse.urlencode(data).encode()).read().decode()
        return self.page
    def summary(self):
        return json.loads(self.op.open(BASE+'?summary=1').read())
    def track(self, ref, mobile):
        self.get('?p=track')
        return self.post('track',{'reference':ref,'mobile':mobile},'?p=track')

def booking(client, service='Plumbing', units='2'):
    client.get('?p=book')
    date = (datetime.date.today()+datetime.timedelta(days=7)).isoformat()
    client.post('book', {'service':service,'units':units,'visit':date,'slot':'9 am – 11 am',
        'note':'FIXORA audit demo <safe> — fictional test record',
        'name':'FIXORA Audit Demo','mobile':'9876543210','email':'audit@example.test','address':'Fictional demo address'}, '?p=book')
    check('Request saved.' in client.page,'booking inserted')
    return re.search(r'Keep (FX\d+) to track',client.page).group(1)

c = Client()
c.get('?p=profile')
check('Track your booking' in c.page,'profile requires active booking')
c.get('?p=unknown')
check('Small fixes.' in c.page,'unknown page falls back home')
ref = booking(c)
check('&lt;safe&gt;' in c.page,'saved description escaped')
check(c.summary()=={'status':'Requested','paid':'0.00','due':'698.00','payments':0},'initial summary')
c.get('?p=pay')
c.post('pay',{'amount':'698.01','method':'UPI'},'?p=pay')
check('no more than the remaining balance' in c.page,'overpayment rejected')
check(c.summary()['payments']==0,'rejected payment not inserted')
for amount in ['0','-10','1.001','1e2']:
    c.post('pay',{'amount':amount,'method':'UPI'},'?p=pay')
    check('alert-error' in c.page, 'invalid payment rejected: '+amount)
c.post('pay',{'amount':'300.25','method':'Cash'},'?p=pay')
check('Select a payment method.' in c.page,'invalid method rejected')
c.post('pay',{'amount':'300.25','method':'UPI'},'?p=pay',token='invalid')
check('Refresh the page' in c.page,'invalid CSRF rejected')
c.post('pay',{'amount':'300.25','method':'UPI'},'?p=pay')
check(c.summary()=={'status':'Requested','paid':'300.25','due':'397.75','payments':1},'part payment and decimal balance')
receipt1 = re.search(r'Demo receipt R-(\d+)',c.page).group(1)
c.post('cancel')
check('Only unpaid requests can be cancelled.' in c.page,'part-paid cancellation blocked')
check(c.summary()['status']=='Requested','blocked cancellation preserves status')
c.get('?p=pay')
c.post('pay',{'amount':'397.75','method':'Card'},'?p=pay')
check(c.summary()=={'status':'Confirmed','paid':'698.00','due':'0.00','payments':2},'final payment confirms booking')
c.get('?p=details&receipt='+receipt1)
check('Amount received: ₹300.25' in c.page,'earlier receipt remains accessible')
c.get('?p=details&receipt=999999999')
check('does not belong to this booking' in c.page,'unrelated receipt rejected')
c.get('?p=profile')
check('Edit contact details' in c.page,'profile accessible after payment')
c.post('profile',{'name':'FIXORA Audit Updated','mobile':'9876543211','email':'updated@example.test','address':'Updated fictional address'},'?p=profile')
check('Contact updated.' in c.page and 'FIXORA Audit Updated' in c.page,'profile update saved after payment')
c.post('pay',{'amount':'0.01','method':'UPI'})
check('no more than the remaining balance' in c.page,'fully paid booking cannot be paid again')
c.post('close')
check('Booking closed.' in c.page,'close record returns home')
c.track(ref,'9876543210')
check('Check the booking reference and mobile number.' in c.page,'old mobile no longer retrieves booking')
c.track(ref,'9876543211')
check('Booking found.' in c.page,'updated mobile retrieves booking')

cancel = Client()
cancel_ref = booking(cancel,'Cleaning','1')
cancel.post('cancel')
check(cancel.summary()=={'status':'Cancelled','paid':'0.00','due':'0.00','payments':0},'unpaid booking cancellation')
cancel.post('pay',{'amount':'1','method':'UPI'})
check('Cancelled bookings cannot be paid.' in cancel.page,'cancelled booking payment rejected')

race = Client()
race_ref = booking(race,'Electrical','1')
a,b = Client(),Client()
a.track(race_ref,'9876543210'); b.track(race_ref,'9876543210')
with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
    list(pool.map(lambda client: client.post('pay',{'amount':'200.00','method':'UPI'}),[a,b]))
check(race.summary()=={'status':'Requested','paid':'200.00','due':'99.00','payments':1},'concurrent payments cannot exceed balance')
result = {'checks':checks,'paid_booking':ref,'cancelled_booking':cancel_ref,'part_paid_booking':race_ref,
          'demo_mobile':'9876543210','updated_mobile':'9876543211'}
Path('/tmp/fixora-test-results.json').write_text(json.dumps(result,indent=2))
print(json.dumps(result,indent=2))
