@page { margin: 0; }
@include('pdf.partials.style')
body { font-size: 11.5px; }
.head { position: relative; height: 168px; color: #ffffff; }
.head .band { height: 168px; }
.brand { position: absolute; left: 46px; top: 34px; font-size: 19px; font-weight: bold; letter-spacing: -0.5px; }
.kind { position: absolute; left: 46px; top: 88px; font-size: 33px; font-weight: bold; letter-spacing: -1px; }
.number { position: absolute; right: 46px; top: 36px; text-align: right; color: #dcebff; line-height: 1.6; }
.number b { color: #ffffff; font-size: 13px; }
.page { padding: 30px 46px 0; }
.people td { width: 50%; padding: 16px 20px; background: #f1f6ff; vertical-align: top; }
.people td:first-child { border-right: 12px solid #ffffff; }
.people b { display: block; margin-top: 3px; font-size: 15px; letter-spacing: -0.3px; }
h2 { margin: 30px 0 10px; font-size: 16px; letter-spacing: -0.4px; }
.rows th { padding: 9px 14px; background: #0a3aa8; color: #ffffff; text-align: left; font-size: 10px; }
.rows td { padding: 12px 14px; border-bottom: 1px solid #e4ebf5; vertical-align: top; }
.pill { padding: 3px 12px 5px; font-size: 10px; }
.foot { position: fixed; left: 46px; right: 46px; bottom: 26px; padding-top: 11px; border-top: 1px solid #e4ebf5; font-size: 8.5px; color: #64748b; }
.foot span { float: right; }
