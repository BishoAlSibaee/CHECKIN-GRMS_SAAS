import { Languages } from "./Languages"
import { MessagesText } from "./MessagesText"
import { Translates } from "./Translates"

export class MessagesColor {

    GreenMessages:string[]
    RedMessages:string[]
    translates:Translates
    LANGUAGE = "en"


    constructor() {
        this.GreenMessages = []
        this.RedMessages = []
        this.translates = new Translates()
        let l = localStorage.getItem("Language")
        if (l != null) {
            this.LANGUAGE = l
        }

        this.GreenMessages.push(MessagesText.getpowerOffSuccess())
        this.GreenMessages.push(MessagesText.getpowerOnSuccess())
        this.GreenMessages.push(MessagesText.getpowerByCardSuccess())
        this.GreenMessages.push(MessagesText.getmessageRoomSuccess())
        this.GreenMessages.push(this.translates.getTranslation("reservationDoneSMS",Languages.ar))
        this.GreenMessages.push(this.translates.getTranslation("reservationDoneSMS",Languages.en))
        this.GreenMessages.push(this.translates.getTranslation("reservationDone",Languages.ar))
        this.GreenMessages.push(this.translates.getTranslation("reservationDone",Languages.en))
        this.GreenMessages.push(this.translates.getTranslation("doorOpen",Languages.ar))
        this.GreenMessages.push(this.translates.getTranslation("doorOpen",Languages.en))

        this.RedMessages.push(MessagesText.getpowerOffFailed())
        this.RedMessages.push(MessagesText.getpowerOnFailed())
        this.RedMessages.push(MessagesText.getpowerByCardFailed())
        this.RedMessages.push(MessagesText.getcleanupOrderFailed())
        this.RedMessages.push(MessagesText.getmessageRoomFailed())
        this.RedMessages.push(this.translates.getTranslation("reservationFailedTitle",Languages.ar))
        this.RedMessages.push(this.translates.getTranslation("reservationFailedTitle",Languages.en))
        this.RedMessages.push(this.translates.getTranslation("roomIsOffline",Languages.en))
        this.RedMessages.push(this.translates.getTranslation("roomIsOffline",Languages.ar))
    }

    isGreen(message:string):boolean {
        return this.GreenMessages.includes(message)
    }

    isRed(message:string):boolean {
        return this.RedMessages.includes(message)
    }
}