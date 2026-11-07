export class MessagesText {

    Texts() { }

    static powerOffFailed = {"en":"power off failed","ar":"فشل اغلاق الطاقة"}
    static powerOffSuccess = {"en":"power off success","ar":"تم اغلاق الطاقة"}
    static powerOnFailed = {"en":"power on failed","ar":"فشل تشغيل الطاقة"}
    static powerOnSuccess = {"en":"power on success","ar":"تم تشغيل الطاقة"}
    static powerByCardFailed = {"en":"power by card failed","ar":"فشل تشغيل وضع البطاقة"}
    static powerByCardSuccess = {"en":"power by card success","ar":"تم تشغيل وضع البطاقة"}
    static cleanupOrderFailed = {"en":"cleanup order failed","ar":"فشل طلب التنظيف"}
    static messageRoomFailed = {"en":"message room failed","ar":"فشل ارسال الرسالة"}
    static messageRoomSuccess = {"en":"message room success","ar":"تم ارسال الرسالة"}

    static getTheLanguage() {
        if (localStorage.getItem('Language') != null) {
            let lang = localStorage.getItem('Language')
            if (lang == "1"){
                return "en"
            }
            else if (lang == "2") {
                return "ar"
            }
        }
        return "en"
    }

    static getpowerOffFailed() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.powerOffFailed.en
        }
        return this.powerOffFailed.ar
    }

    static getpowerOffSuccess() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.powerOffSuccess.en
        }
        return this.powerOffSuccess.ar
    }

    static getpowerOnFailed() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.powerOnFailed.en
        }
        return this.powerOnFailed.ar
    }

    static getpowerOnSuccess() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.powerOnSuccess.en
        }
        return this.powerOnSuccess.ar
    }

    static getpowerByCardFailed() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.powerByCardFailed.en
        }
        return this.powerByCardFailed.ar
    }

    static getpowerByCardSuccess() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.powerByCardSuccess.en
        }
        return this.powerByCardSuccess.ar
    }

    static getcleanupOrderFailed() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.cleanupOrderFailed.en
        }
        return this.cleanupOrderFailed.ar
    }

    static getmessageRoomFailed() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.messageRoomFailed.en
        }
        return this.messageRoomFailed.ar
    }

    static getmessageRoomSuccess() {
        let l = this.getTheLanguage()
        if (this.getTheLanguage() == "en") {
            return this.messageRoomSuccess.en
        }
        return this.messageRoomSuccess.ar
    }

}