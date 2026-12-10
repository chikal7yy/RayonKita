<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - RayonKita</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(110deg, #ddfff0, #f0efff);
            color: #172033;
        }

        .container {    
            min-height: 100vh;
            display: flex;
            align-items: stretch;
            gap: 36px;
            padding: 0 7%;
        }

        .left-panel {
            width: 64%;
            min-height: 100vh;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 64px 24px 32px;
        }

        .school-badge {
            position: absolute;
            top: 18px;
            left: 0;
            background: white;
            color: #07875f;
            border: 1px solid #dceee6;
            border-radius: 20px;
            padding: 7px 15px;
            font-size: 10px;
            font-weight: bold;
        }

        .brand {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .brand-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            background: #07966a;
            color: white;
            border-radius: 8px;
            margin-right: 5px;
        }

        .brand span {
            color: #07966a;
        }

        .left-panel h1 {
            max-width: 570px;
            font-size: 28px;
            line-height: 1.3;
            margin-bottom: 10px;
        }

        .description {
            max-width: 480px;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .promo-box {
            width: 100%;
            max-width: 570px;
            margin-bottom: 20px;
        }

        .promo-box canvas {
            width: 100%;
            aspect-ratio: 16/9;
            display: block;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(7, 150, 106, 0.12);
            border: 1px solid rgba(7, 150, 106, 0.15);
        }

        .features {
            width: 100%;
            max-width: 570px;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
        }

        .feature {
            background: rgba(255,255,255,0.85);
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 15px 12px;
            text-align: left;
            min-height: 95px;
        }

        .feature-icon {
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e6f8ef;
            color: #07966a;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        .feature strong {
            display: block;
            font-size: 11px;
            margin-bottom: 5px;
        }

        .feature small {
            display: block;
            color: #64748b;
            font-size: 9px;
        }

        .copyright {
            position: absolute;
            bottom: -25px;
            font-size: 9px;
            color: #64748b;
        }

        /* BAGIAN KANAN */
        .right-panel {
            width: 36%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-card {
            width: 100%;
            max-width: 360px;
            padding: 22px;
            background: white;
            border: 1px solid #e5eaf0;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(30,50,70,0.05);
        }

        .tag {
            display: inline-block;
            background: #e8fff3;
            color: #07875f;
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 10px;
            margin-bottom: 12px;
        }

        .login-card h2 {
            font-size: 21px;
            margin-bottom: 7px;
        }

        .subtitle {
            color: #64748b;
            font-size: 11px;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 11px;
            border: 1px solid #dce3eb;
            border-radius: 6px;
            font-size: 11px;
            outline: none;
        }

        input:focus {
            border-color: #07966a;
        }

        .options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 10px;
            margin-bottom: 20px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .remember label {
            margin: 0;
            font-weight: normal;
        }

        .options a,
        .help a {
            color: #07966a;
            text-decoration: none;
        }

        .login-button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 6px;
            background: #07966a;
            color: white;
            font-size: 12px;
            font-weight: bold;
            cursor: pointer;
        }

        .login-button:hover {
            background: #067c58;
        }

        .help {
            border-top: 1px solid #e5eaf0;
            margin-top: 18px;
            padding-top: 13px;
            color: #64748b;
            font-size: 9px;
            line-height: 1.6;
        }

        @media (max-width: 800px) {
            .container {
                flex-direction: column;
                padding: 25px 15px;
                gap: 25px;
            }

            .left-panel,
            .right-panel {
                width: 100%;
            }

            .left-panel {
                min-height: auto;
                padding: 55px 10px 20px;
            }

            .school-badge {
                top: 5px;
                left: 10px;
            }

            .copyright {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .left-panel h1 {
                font-size: 24px;
            }

            .features {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <main class="container">
        <section class="left-panel">
            <div class="school-badge">SMK WIKRAMA BOGOR</div>
            <div class="brand">
    <span class="brand-icon">
        <svg viewBox="0 0 24 24" width="20" height="20"
                fill="none" stroke="white" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3L19 6V11C19 15.5 16 19 12 21C8 19 5 15.5 5 11V6L12 3Z"/>
            <path d="M9 12L11 14L15 10"/>
        </svg>
    </span>
    Rayon<span>Kita</span>
</div>

            <h1>
                Sistem Manajemen Kegiatan Rayon & Karakter Siswa Terpadu
            </h1>

            <p class="description">
                Platform digital terpadu untuk mencatat, memantau, dan
                memverifikasi kegiatan serta perkembangan karakter siswa
                SMK Wikrama Bogor.
            </p>

            <div class="promo-box">
                <canvas id="c" width="960" height="540"></canvas>
            </div>

            <div class="features">

                <div class="feature">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <strong>Multi-Role Terintegrasi</strong>
                    <small>Siswa, Pembimbing, Admin</small>
                </div>

                <div class="feature">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                            <path d="m9 14 2 2 4-4"/>
                        </svg>
                    </div>
                    <strong>Monitoring Kegiatan</strong>
                    <small>Aktivitas piket & infak harian</small>
                </div>

                <div class="feature">
                    <div class="feature-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="8" r="6"/>
                            <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                        </svg>
                    </div>
                    <strong>Karakter & Disiplin</strong>
                    <small>Membangun karakter Wikrama</small>
                </div>

            </div>
        </section>

        <section class="right-panel">

            <div class="login-card">

                <span class="tag">Selamat Datang!</span>

                <h2>Masuk ke RayonKita</h2>

                <p class="subtitle">
                    Gunakan akun yang telah disediakan oleh Pembimbing
                    Siswa atau Admin.
                </p>

                @if(session('success'))
                    <div class="alert alert-success" style="background:#d1fae5;color:#065f46;border:1px solid #a7f3d0;padding:10px 12px;border-radius:8px;font-size:13px;margin-bottom:14px;">{{ session('success') }}</div>
                @endif
                @if(session('logout'))
                    <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 12px;border-radius:8px;font-size:13px;margin-bottom:14px;">{{ session('logout') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger" style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;padding:10px 12px;border-radius:8px;font-size:13px;margin-bottom:14px;">{{ session('error') }}</div>
                @endif

<form action="{{ route('login.authenticate') }}" method="POST">
    @csrf

    <div class="form-group">
        <label for="email">Email</label>
        <input
            type="email"
            id="email"
            name="email"
            placeholder="namasiswa@smkwikrama.sch.id"
            value="{{ old('email') }}"
            required
        >
    </div>

    <div class="form-group">
        <label for="password">Kata Sandi</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Masukkan kata sandi"
            required
        >
    </div>

    @error('email')
        <p style="color: red; font-size: 12px; margin-bottom: 10px;">
            {{ $message }}
        </p>
    @enderror

    <div class="options">
        <div class="remember">
            <input
                type="checkbox"
                id="remember"
                name="remember"
                value="1"
            >
            <label for="remember">Ingat saya</label>
        </div>
    </div>

    <button type="submit" class="login-button">
        Masuk →
    </button>
</form>


                <div class="help">
                        lupa kata sandi? silahkan
                    <a href="#">Unit Center</a> untuk bantuan.
                </div>

            </div>

        </section>

    </main>

    <script>
    (() => {
        const cv=document.getElementById('c'),x=cv.getContext('2d'),W=960,H=540,T=30,G='#07966a',DK='#0b3d2e',LV='#8b7bff';
        const E=v=>v<0?0:v>1?1:v,P=(t,a,d)=>E((t-a)/d),O=v=>1-Math.pow(1-E(v),3),IO=v=>{v=E(v);return v<.5?4*v*v*v:1-Math.pow(-2*v+2,3)/2},BK=v=>{v=E(v);return 1+2.70158*Math.pow(v-1,3)+1.70158*Math.pow(v-1,2)};
        const A=(t,a,b,f=.5)=>E((t-a)/f)*E((b-t)/f),L=(a,b,u)=>a+(b-a)*u;
        const hh=(i,k)=>{const v=Math.sin(i*12.9898+k*78.233)*43758.5453;return v-Math.floor(v)};
        const rr=(X,Y,w,h,r,f,sh)=>{x.save();if(sh){x.shadowColor='rgba(7,150,106,.22)';x.shadowBlur=26;x.shadowOffsetY=9}x.fillStyle=f;x.beginPath();x.roundRect(X,Y,w,h,r);x.fill();x.restore()};
        const tx=(s,X,Y,sz,c,wt,al)=>{x.font=`${wt||700} ${sz}px "Segoe UI",system-ui,sans-serif`;x.fillStyle=c;x.textAlign=al||'center';x.textBaseline='middle';x.fillText(s,X,Y)};
        const bar=(X,Y,w,h,c)=>rr(X,Y,Math.max(w,0),h,h/2,c);
        function shield(cx,cy,s,ck,glow){x.save();x.translate(cx,cy);x.scale(s,s);
         if(glow){const g=x.createRadialGradient(0,0,.3,0,0,2.2);g.addColorStop(0,'rgba(7,150,106,'+.35*glow+')');g.addColorStop(1,'rgba(7,150,106,0)');x.fillStyle=g;x.fillRect(-3,-3,6,6)}
         const path=k=>{x.beginPath();x.moveTo(0,-1*k);x.lineTo(.85*k,-.7*k);x.bezierCurveTo(.85*k,.2*k,.5*k,.75*k,0,k);x.bezierCurveTo(-.5*k,.75*k,-.85*k,.2*k,-.85*k,-.7*k);x.closePath()};
         const g=x.createLinearGradient(0,-1,0,1);g.addColorStop(0,'#19c996');g.addColorStop(1,G);
         x.shadowColor='rgba(7,150,106,.5)';x.shadowBlur=.5*s;x.shadowOffsetY=.12*s;x.fillStyle=g;path(1);x.fill();x.shadowColor='transparent';
         x.fillStyle='rgba(255,255,255,.16)';path(.8);x.fill();
         x.strokeStyle='#fff';x.lineWidth=.15;x.lineCap='round';x.lineJoin='round';x.beginPath();x.moveTo(-.36,.02);
         if(ck<.35)x.lineTo(L(-.36,-.1,ck/.35),L(.02,.3,ck/.35));else{x.lineTo(-.1,.3);const u=(ck-.35)/.65;x.lineTo(L(-.1,.4,u),L(.3,-.26,u))}x.stroke();x.restore()}
        function person(cx,cy,r,c,k,act,al){x.save();x.globalAlpha*=al;x.translate(cx,cy);x.scale(al<1?.6+.4*al:1,al<1?.6+.4*al:1);x.translate(-cx,-cy);
         x.shadowColor='rgba(7,150,106,.25)';x.shadowBlur=20;x.shadowOffsetY=6;x.fillStyle='#fff';x.beginPath();x.arc(cx,cy,r,0,7);x.fill();x.shadowColor='transparent';
         if(act){x.strokeStyle=c;x.lineWidth=4;x.stroke()}
         x.fillStyle=c;x.beginPath();x.arc(cx,cy-r*.18,r*.27,0,7);x.fill();x.beginPath();x.ellipse(cx,cy+r*.52,r*.5,r*.38,0,Math.PI,0);x.fill();
         x.beginPath();x.arc(cx+r*.72,cy-r*.72,r*.26,0,7);x.fillStyle=c;x.fill();tx(['✎','★','⚙'][k],cx+r*.72,cy-r*.72,r*.3,'#fff',700);x.restore()}
        function login(X,Y,w,h){x.fillStyle='#f6fffa';x.fillRect(X,Y,w,h);const cw=w*.52,cx=X+w/2-cw/2,cy=Y+h*.14;rr(cx,cy,cw,h*.72,12,'#fff',1);
         shield(X+w/2,cy+h*.17,h*.09,1);tx('Masuk ke RayonKita',X+w/2,cy+h*.33,h*.06,DK);bar(cx+cw*.1,cy+h*.4,cw*.8,h*.07,'#e8eef0');bar(cx+cw*.1,cy+h*.5,cw*.8,h*.07,'#e8eef0');rr(cx+cw*.1,cy+h*.61,cw*.8,h*.08,h*.04,G);tx('Masuk',X+w/2,cy+h*.65,h*.045,'#fff')}
        function dash(X,Y,w,h,t){x.fillStyle='#f6fffa';x.fillRect(X,Y,w,h);x.fillStyle=G;x.fillRect(X,Y,w*.2,h);for(let i=0;i<5;i++)bar(X+w*.04,Y+h*(.14+i*.1),w*(i?.12:.1),h*.035,'rgba(255,255,255,'+(i?.5:.95)+')');
         tx('Dashboard',X+w*.27,Y+h*.08,h*.05,DK,800,'left');
         for(let i=0;i<3;i++){const a=O(P(t,i*.2,.6));rr(X+w*(.24+i*.25),Y+h*.16+(1-a)*14,w*.22,h*.2,8,'#fff',1);bar(X+w*(.26+i*.25),Y+h*.22,w*.1,h*.03,'#cfe9de');tx([96,88,92][i]+'%',X+w*(.26+i*.25),Y+h*.3,h*.06,G,800,'left')}
         for(let i=0;i<7;i++){const bh=h*.3*(.35+.65*hh(i,9))*O(P(t,.5+i*.08,.7));rr(X+w*(.26+i*.095),Y+h*.92-bh,w*.06,bh,4,i%2?'#b9ecd6':G)}}
        function paper(p,t){const q=IO(P(t,.5,2.5)),r=p.r*(1-q),a=p.a+q*7,al=1-E((q-.85)/.15);if(al<=0)return;
         const X=480+Math.cos(a)*r*1.3+Math.sin(t*3+p.a)*(1-q)*4,Y=205+Math.sin(a)*r*.85;x.save();x.globalAlpha=al;x.translate(X,Y);x.rotate(p.rot+q*9);x.scale(1-q*.5,1-q*.5);
         x.shadowColor='rgba(0,0,0,.15)';x.shadowBlur=8;x.fillStyle=['#fffdf0','#eef6ff','#fff4f4'][p.k];x.fillRect(-p.w/2,-p.w*.65,p.w,p.w*1.3);x.shadowColor='transparent';
         tx(['ABSENSI','PIKET','CATATAN'][p.k],0,-p.w*.5,9,'#778',800);x.fillStyle='#c5ccd6';for(let i=0;i<5;i++)x.fillRect(-p.w*.4,-p.w*.3+i*p.w*.17,p.w*.8*(.5+.5*hh(i,p.k)),2);x.restore()}
        const papers=[];for(let i=0;i<32;i++)papers.push({a:hh(i,1)*6.28,r:50+hh(i,2)*330,rot:hh(i,3)*6.28,k:i%3,w:62+hh(i,4)*26});
        const names=['Siswa','Pembimbing Siswa','Admin'],cols=[G,LV,'#0ea5a4'],IP=[[240,100],[480,100],[720,100]];
        function cursor(X,Y,s){x.save();x.translate(X,Y);x.scale(s,s);x.fillStyle='#fff';x.strokeStyle='#1f2937';x.lineWidth=2;x.beginPath();x.moveTo(0,0);x.lineTo(0,22);x.lineTo(6,17);x.lineTo(11,27);x.lineTo(15,25);x.lineTo(10,16);x.lineTo(18,16);x.closePath();x.fill();x.stroke();x.restore()}
        function draw(t){
         const bg=x.createLinearGradient(0,0,W,H);bg.addColorStop(0,'#ddfff0');bg.addColorStop(1,'#f0efff');x.fillStyle=bg;x.fillRect(0,0,W,H);
         for(let i=0;i<5;i++){x.fillStyle=i%2?'rgba(139,123,255,.08)':'rgba(7,150,106,.07)';x.beginPath();x.arc(120+i*190+Math.sin(t*.5+i)*30,100+(i%3)*160+Math.cos(t*.4+i)*25,70+i*14,0,7);x.fill()}
         // S1
         let a=A(t,0,5.4,.01)*(1-O(P(t,4.7,.7)));
         if(a>0){x.save();x.globalAlpha=a;x.translate(0,-O(P(t,4.7,.7))*60);papers.forEach(p=>paper(p,t));
          const sp=BK(P(t,2.6,.8));if(sp>0){const rg=P(t,2.7,1);x.strokeStyle='rgba(7,150,106,'+(1-rg)*.5+')';x.lineWidth=4;x.beginPath();x.arc(480,190,40+rg*200,0,7);x.stroke();shield(480,190,95*sp,P(t,3,.6),.6+.4*Math.sin(t*4))}
          const lp=BK(P(t,3.4,.7));if(lp>0){x.save();x.translate(480,325);x.scale(lp,lp);x.font='800 64px "Segoe UI",system-ui,sans-serif';x.textAlign='left';const w1=x.measureText('Rayon').width,w2=x.measureText('Kita').width;x.fillStyle=DK;x.fillText('Rayon',-(w1+w2)/2,0);x.fillStyle=G;x.fillText('Kita',-(w1+w2)/2+w1,0);x.restore()}
          const bp=BK(P(t,3.9,.7));if(bp>0){x.save();x.translate(480,392);x.scale(bp,bp);rr(-130,-17,260,34,17,G);tx('SMK WIKRAMA BOGOR',0,1,16,'#fff',800);x.restore()}x.restore()}
         // S2
         a=A(t,5,12.2,.5);if(a>0){x.save();x.globalAlpha=a;
          const lo=-620*(1-O(P(t,5.2,1.2))),po=520*(1-O(P(t,5.6,1.2))),X=150+lo,Y=70;
          rr(X-8,Y-8,468,284,14,'#1f2937',1);x.save();x.beginPath();x.roundRect(X,Y,452,268,8);x.clip();login(X,Y,452,268);x.globalAlpha=O(P(t,8,.8));dash(X,Y,452,268,t-8);x.restore();rr(X-50,Y+276,552,14,7,'#cfd6dd');
          const PX=640+po;rr(PX,110,130,270,24,'#1f2937',1);x.save();x.beginPath();x.roundRect(PX+7,120,116,250,17);x.clip();login(PX+7,120,116,250);x.globalAlpha=O(P(t,8.2,.8));dash(PX+7,120,116,250,t-8.2);x.restore();
          [['Jurnal Harian',560,60,8.6],['Jadwal Piket',20,300,9.1],['Infak',560,330,9.6]].forEach(c=>{const s=BK(P(t,c[3],.6));if(s>0){x.save();x.translate(c[1]+80,c[2]+22+Math.sin(t*2+c[1])*5);x.scale(s,s);rr(-80,-22,160,44,12,'#fff',1);x.fillStyle=G;x.beginPath();x.arc(-56,0,11,0,7);x.fill();tx('✓',-56,1,13,'#fff');tx(c[0],6,1,15,DK);x.restore()}});
          const cp=P(t,7.2,1.8);x.save();x.beginPath();x.rect(0,425,W*cp,60);x.clip();tx('Sistem Manajemen Kegiatan Rayon & Karakter Siswa Terpadu',480,455,25,DK,800);x.restore();x.restore()}
         // S3
         a=A(t,12,20.2,.5);if(a>0){x.save();x.globalAlpha=a;const act=t<16.3?0:t<18.3?1:2;
          const lp=P(t,13,1);x.lineCap='round';x.shadowColor=G;x.shadowBlur=12;x.strokeStyle='rgba(7,150,106,.55)';x.lineWidth=4;
          [[0,1],[1,2]].forEach(l=>{const A1=IP[l[0]],B1=IP[l[1]];x.beginPath();x.moveTo(A1[0],A1[1]);x.lineTo(L(A1[0],B1[0],lp),L(A1[1],B1[1],lp));x.stroke();if(lp>=1){const u=(t*.6+l[0]*.5)%1;x.fillStyle='#fff';x.beginPath();x.arc(L(A1[0],B1[0],u),A1[1],5,0,7);x.fill()}});
          x.beginPath();x.moveTo(240,100);x.quadraticCurveTo(480,10,L(240,720,lp),L(100,100,lp));x.stroke();x.shadowColor='transparent';
          IP.forEach((p,i)=>{const s=O(P(t,12.3+i*.35,.6));person(p[0],p[1],38,cols[i],i,i==act&&t>13.5,s);if(s>0){x.globalAlpha=a*s;tx(names[i],p[0],152,17,i==act?DK:'#6b7f78',800);x.globalAlpha=a}});
          const X=170,Y=185,wd=620,ht=300,ca=A(t,13.8,19.9,.35);
          if(t>13.6){x.globalAlpha=a*ca;rr(X,Y,wd,ht,18,'#fff',1);
           if(act==0){const tt=t-14;tx('Jurnal Harian',X+28,Y+32,20,DK,800,'left');
            for(let i=0;i<3;i++)bar(X+28,Y+62+i*28,440*(.55+.45*hh(i,3))*P(tt,.3+i*.5,.6),12,'#d7e6e0');
            tx('Infak',X+28,Y+170,15,'#6b7f78',700,'left');rr(X+28,Y+185,200,40,10,'#f1f7f4');tx('Rp 5.000'.slice(0,Math.floor(P(tt,1.3,.7)*8)),X+42,Y+206,17,DK,800,'left');
            const pr=tt>2.1&&tt<2.35?.93:1;x.save();x.translate(X+wd-98,Y+250);x.scale(pr,pr);rr(-70,-22,140,44,12,pr<1?'#057a56':G);tx('Kirim',0,1,17,'#fff',800);x.restore();
            const ts=BK(P(tt,2.3,.5));if(ts>0){x.save();x.translate(X+wd-100,Y+34);x.scale(ts,ts);rr(-70,-16,140,32,16,G);tx('Terkirim ✓',0,1,15,'#fff',800);x.restore()}}
           if(act==1){const tt=t-16.3;tx('Jadwal Piket',X+28,Y+32,20,DK,800,'left');
            ['Sen','Sel','Rab','Kam','Jum'].forEach((d,i)=>{const s=BK(P(tt,.2+i*.18,.5));x.save();x.translate(X+80+i*116,Y+98);x.scale(s,s);rr(-50,-32,100,64,12,i==2?'#e9e5ff':'#e6f7ef');tx(d,0,-14,15,DK,800);bar(-30,2,60,9,i==2?LV:G);bar(-20,17,40,7,'#c9d6d0');x.restore()});
            tx('Catatan Keterlambatan',X+28,Y+175,16,DK,800,'left');
            for(let i=0;i<3;i++){const s=O(P(tt,1+i*.3,.5));x.globalAlpha=a*ca*s;rr(X+28+(1-s)*30,Y+192+i*34,wd-56,28,8,'#fff7e6');bar(X+44,Y+201+i*34,120+hh(i,5)*80,10,'#e2d4b8');rr(X+wd-110,Y+196+i*34,70,20,10,'#f59e0b');tx(['07:12','07:05','07:21'][i],X+wd-75,Y+206+i*34,12,'#fff',800)}x.globalAlpha=a*ca}
           if(act==2){const tt=t-18.3,ok=tt>1;tx('Verifikasi Data',X+28,Y+32,20,DK,800,'left');
            for(let i=0;i<3;i++){const y=Y+62+i*50;x.fillStyle='#e6f7ef';x.beginPath();x.arc(X+46,y+18,15,0,7);x.fill();bar(X+72,y+12,140+hh(i,6)*90,10,'#d7e6e0');bar(X+72,y+28,80,7,'#e6ece9');const done=tt>1+i*.12;rr(X+wd-190,y+4,160,28,14,done?G:'#f59e0b');tx(done?'Terverifikasi ✓':'Menunggu',X+wd-110,y+19,13,'#fff',800)}
            const pr=tt>.95&&tt<1.2?.93:1;x.save();x.translate(X+108,Y+256);x.scale(pr,pr);rr(-80,-22,160,44,12,ok?G:'#0b6b4d');tx('Konfirmasi',0,1,17,'#fff',800);x.restore();
            const es=BK(P(tt,1.5,.5));if(es>0){x.save();x.translate(X+wd-120,Y+256);x.scale(es,es);rr(-95,-22,190,44,12,'#f0efff');tx('⬇ Export Laporan',0,-5,15,LV,800);tx('PDF · XLSX',0,12,11,'#6b7f78',700);x.restore()}
            const cu=IO(P(tt,.1,.85));if(tt>.1&&tt<2.6)cursor(L(X+wd-90,X+118,cu),L(Y+120,Y+262,cu),1)}}
          x.restore()}
         // S4
         a=A(t,19.8,26.4,.5);if(a>0){x.save();x.globalAlpha=a;const tt=t-20,X=100,Y=50,wd=760,ht=440;rr(X,Y,wd,ht,22,'#fff',1);tx('Ringkasan Rayon',X+36,Y+42,23,DK,800,'left');tx('Transparan  ·  Terorganisir  ·  Tanpa kertas',X+36,Y+72,14,'#6b7f78',600,'left');
          [['Kehadiran',96],['Jurnal Terkumpul',88],['Piket Tertib',92]].forEach((b,i)=>{const y=Y+120+i*72,pg=O(P(tt,.5+i*.4,1.4));tx(b[0],X+36,y,16,DK,700,'left');tx(Math.round(b[1]*pg)+'%',X+420,y,16,G,800,'right');bar(X+36,y+16,384,14,'#e6f7ef');bar(X+36,y+16,384*b[1]/100*pg,14,G);const c=BK(P(tt,1.8+i*.4,.5));if(c>0){x.save();x.translate(X+450,y+23);x.scale(c,c);x.fillStyle=G;x.beginPath();x.arc(0,0,13,0,7);x.fill();tx('✓',0,1,16,'#fff',800);x.restore()}});
          const bx=X+590,by=Y+190-(1-O(P(tt,1,1.4)))*70,pr=O(P(tt,1.2,2));x.save();x.globalAlpha=a*O(P(tt,.8,.6));x.lineWidth=16;x.lineCap='round';x.strokeStyle='#e6f7ef';x.beginPath();x.arc(bx,by,70,0,7);x.stroke();x.strokeStyle=G;x.beginPath();x.arc(bx,by,70,-Math.PI/2,-Math.PI/2+6.283*.92*pr);x.stroke();
          tx(String(Math.round(92*pr)),bx,by+4,44,DK,800);tx('SKOR DISIPLIN',bx,by+100,14,G,800);
          const sp=BK(P(tt,2.4,.6));x.translate(bx,by-96);x.scale(sp,sp);x.fillStyle='#ffc233';x.beginPath();for(let i=0;i<10;i++){const r=i%2?9:20,an=-Math.PI/2+i*Math.PI/5;x.lineTo(Math.cos(an)*r,Math.sin(an)*r)}x.fill();x.restore();
          ['Terorganisir','Transparan','Paperless'].forEach((c,i)=>{const on=tt>2.4+i*.8,s=on?BK(P(tt,2.4+i*.8,.4)):1,cx=X+120+i*190;x.save();x.translate(cx,Y+ht-52);x.scale(.9+.1*s,.9+.1*s);rr(-82,-20,164,40,20,on?G:'#eef3f1');tx((on?'✓ ':'')+c,0,1,15,on?'#fff':'#9aa9a3',800);x.restore()});x.restore()}
         // S5
         a=E((t-25.9)/.5)*(1-E((t-29.2)/.8));if(a>0){x.save();x.globalAlpha=a;const z=L(1.9,1,O(P(t,26,1.8)));x.translate(480,215);x.scale(z,z);x.translate(-480,-215);shield(480,185,84,1,.7);
          x.restore();x.save();x.globalAlpha=a;x.font='800 50px "Segoe UI",system-ui,sans-serif';x.textAlign='left';const w1=x.measureText('Rayon').width,w2=x.measureText('Kita').width;x.fillStyle=DK;x.globalAlpha=a*O(P(t,27,.8));x.fillText('Rayon',480-(w1+w2)/2,335);x.fillStyle=G;x.fillText('Kita',480-(w1+w2)/2+w1,335);
          x.globalAlpha=a*O(P(t,27.6,.8));tx('Membangun Karakter & Disiplin Terpadu',480,385+(1-O(P(t,27.6,.8)))*12,25,DK,700);x.restore()}
        }
        // player loop
        let t=0,last=performance.now();
        function frame(n){const dt=Math.min((n-last)/1000,.1);last=n;t=(t+dt)%T;draw(t);requestAnimationFrame(frame)}
        requestAnimationFrame(frame);
    })();
    </script>

</body>
</html>