export class PROJECTVARIABLES {
    id:number
    Hotel:number
    Temp:number
    Interval:number
    DoorWarning:number
    CheckinModeActive:number
    CheckInModeTime:number
    CheckinActions:string|any
    CheckoutModeActive:number
    CheckOutModeTime:number
    CheckoutActions:string|any
    WelcomeMessage:string
    Logo:string
    PoweroffClientIn:number
    PoweroffAfterHK:number
    ACSenarioActive:number
    OnClientBack:string|any
    HKCleanupTime:number
    GuestApp:number
    // the reservations of the hotel come from its PMS: the reception does not book, extend or check out here
    pms_linked?: boolean
    CheckoutTime:string
    PowerSaver:number
    // the power scenario of the control device: on or off for the hotel, and for the booked rooms only or every room
    PowerScenarioActive?:number
    PowerScenarioBookedOnly?:number


    constructor(id:number,Hotel:number,Temp:number,Interval:number,DoorWorning:number,ChecnInModeTime:number,CheckOutModeTime:number,WelcomeMessage:string,Logo:string,PowerTurnOffClientIn:number,PowerTurnOffRoomService:number,ACSenarioActive:number,HKCleanupTime:number,CheckinModeActive:number,CheckoutModeActive:number,guestApp:number,CheckoutTime:string,powerSaver:number){ 
        this.id = id
        this.Hotel = Hotel
        this.Temp = Temp
        this.Interval = Interval
        this.DoorWarning = DoorWorning
        this.CheckInModeTime = ChecnInModeTime
        this.CheckOutModeTime = CheckOutModeTime
        this.WelcomeMessage = WelcomeMessage
        this.Logo = Logo
        this.PoweroffClientIn = PowerTurnOffClientIn
        this.PoweroffAfterHK = PowerTurnOffRoomService
        this.ACSenarioActive = ACSenarioActive
        this.HKCleanupTime = HKCleanupTime
        this.CheckinModeActive = CheckinModeActive
        this.CheckoutModeActive = CheckoutModeActive
        this.GuestApp = guestApp
        this.CheckoutTime = CheckoutTime
        this.PowerSaver = powerSaver
    }


}