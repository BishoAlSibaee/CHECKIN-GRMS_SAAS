import { Component, OnInit } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { MatDialog } from '@angular/material/dialog';
import { MessageDialogComponent } from '../../Dialogs/message-dialog/message-dialog.component';
import { Router } from '@angular/router';
import { MessagingService } from '../../service/messaging.service';
import { AppComponent } from '../../app.component';
import { SessionService } from '../../session.service';

// the text of the page in both languages (the language of the application is localStorage "Language": "1" English, "2" Arabic)
const TEXT: { [key: string]: { en: string, ar: string } } = {
  tagline: { en: 'Every room. Every guest. One screen.', ar: 'كل غرفة. كل نزيل. شاشة واحدة.' },
  taglineSub: { en: 'Reception, housekeeping and room control in one place.', ar: 'الاستقبال والخدمات والتحكم بالغرف في مكان واحد.' },
  welcome: { en: 'Welcome back', ar: 'مرحبًا بعودتك' },
  sub: { en: 'Sign in with your job number', ar: 'سجّل الدخول برقمك الوظيفي' },
  jobNumber: { en: 'Job Number', ar: 'الرقم الوظيفي' },
  jobPlaceholder: { en: 'e.g. 1001', ar: 'مثال: 1001' },
  password: { en: 'Password', ar: 'كلمة المرور' },
  login: { en: 'Login', ar: 'تسجيل الدخول' },
  signing: { en: 'Signing in...', ar: 'جارٍ تسجيل الدخول...' },
  show: { en: 'Show password', ar: 'إظهار كلمة المرور' },
  hide: { en: 'Hide password', ar: 'إخفاء كلمة المرور' },
  enterUser: { en: 'Please enter the job number', ar: 'أدخل الرقم الوظيفي' },
  enterPass: { en: 'Please enter the password', ar: 'أدخل كلمة المرور' },
  badChars: { en: 'The job number and the password must not contain < > / " \' or spaces', ar: 'يجب ألا يحتوي الرقم الوظيفي وكلمة المرور على < > / " \' أو مسافات' },
  noServer: { en: 'Cannot reach the server, try again', ar: 'تعذّر الوصول إلى الخادم، حاول مرة أخرى' },
  noDb: { en: 'Cannot connect to the database', ar: 'تعذّر الاتصال بقاعدة البيانات' }
};

// what the server answers, shown in the language of the page (anything else is shown as the server wrote it)
const SERVER: { [message: string]: { en: string, ar: string } } = {
  'no such user': { en: 'No such user', ar: 'المستخدم غير موجود' },
  'invailed password': { en: 'Invalid password', ar: 'كلمة المرور غير صحيحة' },
  'not allowed to login to Reception': { en: 'This user is not allowed to sign in to the reception', ar: 'هذا المستخدم غير مسموح له بالدخول إلى الاستقبال' }
};

@Component({
  selector: 'app-login-page',
  templateUrl: './login-page.component.html',
  styleUrls: ['./login-page.component.css']
})
export class LoginPageComponent implements OnInit {
  url = AppComponent.apiUrlUsers + 'login';
  user: string
  pass:any
  result: string = '';
  static theUser: any;
  static id: any;
  static loginSt = false;
  show = true;
  hidden = false;
  Hotels: any[] = [];
  selectedHotel:any
  HotelId:any
  Hotel: string
  hotelHidden = false;
  temparr = [];
  DarkColor
  LightColor = AppComponent.LightColor
  private ProjectName = "Test";
  background="./assets/image/room.jpg"
  showPass = false
  loading = false
  errorMsg = ''

  constructor(
    private http: HttpClient,
    public dialog: MatDialog,
    public me: MessagingService,
    private router: Router,
    public mess: MessageDialogComponent,
    private session: SessionService,
  ) {
    this.DarkColor = AppComponent.DarkColor
    this.user = ''
    this.Hotel = '1'
    this.pass=""
  }

  ngOnInit(): void {
    localStorage.setItem("Hotel", AppComponent.Hotel)
    localStorage.setItem("HotelId", AppComponent.HotelId);
    this.hotelHidden = true
    localStorage.setItem("FirstUse", "1")
    AppComponent.FirstUse = true
  }

  isRtl(): boolean { return localStorage.getItem("Language") == "2" }

  t(key: string): string { const x = TEXT[key]; return x ? (this.isRtl() ? x.ar : x.en) : key }

  setLang(n: number) { localStorage.setItem("Language", String(n)); this.errorMsg = '' }

  private serverMessage(message: string): string {
    const x = SERVER[message]
    return x ? (this.isRtl() ? x.ar : x.en) : message
  }

  logIn() {
    this.errorMsg = ''
    const user = (this.user == null ? '' : String(this.user)).trim()
    const pass = this.pass == null ? '' : String(this.pass)
    if (user == '') { this.errorMsg = this.t('enterUser'); return }
    if (pass == '') { this.errorMsg = this.t('enterPass'); return }
    const bad = ["<", ">", "/", " ", "\"", "\'"]
    if (bad.some(c => user.includes(c)) || bad.some(c => pass.includes(c))) { this.errorMsg = this.t('badChars'); return }

    this.loading = true
    const formData = new FormData();
    formData.append("job_number", user)
    formData.append("password", pass)
    this.http.post(this.url, formData).subscribe({
      next: (data) => {
        let arr = JSON.stringify(data)
        let result = JSON.parse(arr)
        if (result.result == "success") {
          var myUser = result.user;
          LoginPageComponent.loginSt = true
          LoginPageComponent.theUser = myUser
          AppComponent.theUser = myUser
          AppComponent.MyToken = result.my_token
          localStorage.setItem("refresh", "0")
          // the database is closed: sign in to Firebase with the token the server makes for this user before the screens read it
          this.session.startFirebase().then(() => {
            this.loading = false
            this.router.navigate(['mainPage'])
            this.doHideLogin()
          }).catch((e) => {
            this.loading = false
            AppComponent.MyToken = undefined as any
            this.errorMsg = this.t('noDb') + (e && e.message ? ': ' + e.message : '')
          })
        }
        else {
          this.loading = false
          let er = ""
          if (typeof result.error == "object" && result.error != null) {
            // the validation of the server: one message for each field
            er = result.error['department'] || result.error['password'] || result.error['job_number'] || ""
            if (Array.isArray(er)) { er = er[0] }
          } else {
            er = result.error
          }
          this.errorMsg = this.serverMessage(String(er || 'error'))
        }
      },
      error: () => {
        this.loading = false
        this.errorMsg = this.t('noServer')
      }
    })
  }

  doHideLogin() {
    this.hidden = !this.hidden;
  }

}
