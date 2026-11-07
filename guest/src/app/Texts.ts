import { text } from "./text";

export class Texts {

  private Texts: text[]

  constructor() {
    this.Texts = []

    this.Texts.push(new text("upcomingTitle", "Your reservation is confirmed", "تم تأكيد حجزك"))
    this.Texts.push(new text("upcomingText", "The room controls open at check-in:", "تفتح أزرار التحكم بالغرفة عند الدخول:"))
    this.Texts.push(new text("welcomeTo", "Welcome To", "مرحبا بكم في"))
    this.Texts.push(new text("welcome", "Welcome", "مرحبا"))
    this.Texts.push(new text("reservationNumber", "Reservation Number", "رقم الحجز"))
    this.Texts.push(new text("checkin", "Checkin", "الدخول"))
    this.Texts.push(new text("checkout", "CheckOut", "الخروج"))
    this.Texts.push(new text("room", "Room", "الغرفة"))
    this.Texts.push(new text("door", "Door", "الباب"))
    this.Texts.push(new text("services", "Services", "الخدمات"))
    this.Texts.push(new text("lights", "Lights", "الاضاءة"))
    this.Texts.push(new text("curtain", "Curtain", "الستارة"))
    this.Texts.push(new text("ac", "AC", "المكيف"))
    this.Texts.push(new text("restaurants", "Restaurants", "المطعم"))
    this.Texts.push(new text("cleanup", "Cleanup", "نظافة"))
    this.Texts.push(new text("laundry", "Laundry", "المغسلة"))
    this.Texts.push(new text("dnd", "DND", "عدم الازعاج"))
    this.Texts.push(new text("sos", "SOS", "الطوارئ"))
    this.Texts.push(new text("roomService", "Room Service", "خدمة الغرف"))
    this.Texts.push(new text("Login", "Login", "تسجيل الدخول"))
    this.Texts.push(new text("AllFields", "All Fields Required", "جميع الحقول مطلوبة"))
    this.Texts.push(new text("Warning", "Warning", "تنبيه"))
    this.Texts.push(new text("parking", "Parking", "المواقف"))
    this.Texts.push(new text("MobileNumper", "Mobile Numper", "تنبيه"))
    this.Texts.push(new text("Password", "Password", "كلمة المرور"))
    this.Texts.push(new text("shutter", "Shutter", "شتر"))
    this.Texts.push(new text("intro1", "Enter Your Mobile Number To Login", "أدخـل رقـم جـوالـك لـتـسـجـيـل الـدخـول"))
    this.Texts.push(new text("intro2", "And Easily Control Your Room Devices", "واسـتـمـتـع بـالـتـحـكـم بـأجـهـزة غـرفـتـك بـكـل راحـة"))
    this.Texts.push(new text("Welcome1", "Welcome To", " اهــــلا بــــك فـي"))
    this.Texts.push(new text("YorPhone", "Enter Yor Phone", "أدخل رقم الجوال"))
  }

  getText(id: string, language: string) {
    for (let t of this.Texts) {
      if (t.id == id) {
        return t.getText(language)
      }
    }
    return "no translation"
  }
}
