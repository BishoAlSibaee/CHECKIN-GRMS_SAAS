import { AngularFireDatabase } from "@angular/fire/compat/database"
import { Card } from "./Card"
import { MatDialog, MatDialogConfig } from "@angular/material/dialog"
import { ReadCardDialogComponent } from "../read-card-dialog/read-card-dialog.component"
import { ROOMCLASS } from "../ROOMCLASS"
import { AppComponent } from "../app.component"

export class CardIssuer {
  name: string
  action_error:string
  action_result:boolean
  active:boolean
  card_type: string
  isConnected:boolean
  issuerRef
  controlRef
  cardRef
  resultRef
  errorRef

  roomLetters = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z']
  

  public static IssueAction = "issue"
  public static ReadAction = "read"
  public static CancelAction = "cancel"
  public static ConnectAction = "connect"
  public static NoneAction = "none"
  public currentAction = CardIssuer.NoneAction


  constructor(name: string,action_error:string,action_result:boolean,active:boolean,card_type:string,db:AngularFireDatabase) {
    this.name = name
    this.action_error = action_error
    this.action_result = action_result
    this.active = active
    this.card_type = card_type
    this.isConnected = false
    this.errorRef = db.object(localStorage.getItem("Hotel")+"/CardIssuers/"+this.name+"/action_error")
    this.resultRef = db.object(localStorage.getItem("Hotel")+"/CardIssuers/"+this.name+"/action_result")
    this.issuerRef = db.object(localStorage.getItem("Hotel")+"/CardIssuers/"+this.name)
    this.controlRef = db.object(localStorage.getItem("Hotel")+"/CardIssuers/"+this.name+"/card/action")
    this.cardRef = db.object(localStorage.getItem("Hotel")+"/CardIssuers/"+this.name+"/card")
  }

    setIssuerListener(db:AngularFireDatabase) 
    {
        db.object(localStorage.getItem("Hotel")+"/CardIssuers/"+this.name).valueChanges().subscribe((data:any) => {
        if (data) 
        {
            this.action_result = data.action_result
            this.action_error = data.action_error
            this.active = data.active
            this.card_type = data.card_type
            this.isConnected = data.isConnected
        }
        });
        this.controlRef.valueChanges().subscribe((data:any) => {
            if (data) 
            {
                this.currentAction = data
            }
        })
    }

    freeCard() 
    {
        this.cardRef.set(new Card(CardIssuer.NoneAction,"5","","","",""))
    }

    issueCard(card:Card) 
    {
        this.clearError()
        card.action = CardIssuer.NoneAction
        let ref = this.cardRef.valueChanges().subscribe( async (data:any) =>
        {
            console.log("Card Data: ", data)
            if (data.room_number == card.room_number && data.checkin_time == card.checkin_time && data.checkout_time == card.checkout_time) 
            {
                this.controlRef.set(CardIssuer.IssueAction)
                ref.unsubscribe()
            }
            
        })
        this.cardRef.set(card)
    }

    readCard(dialog:MatDialog)
    {
        this.clearError()
        let c = 0
        let firstCard = new Card("", "", "", "", "", "")
        this.freeCard()
        let ref = this.controlRef.valueChanges().subscribe((data:any) => {
            if (data) 
            {
                if (data == CardIssuer.ReadAction) 
                {
                    console.log("read_problem: "+ CardIssuer.ReadAction)
                    let ref2 =this.cardRef.valueChanges().subscribe((cardData:any) => {
                        c++;
                        if (c == 1) 
                        {
                            firstCard = new Card(cardData.action, cardData.card_type, cardData.checkin_time, cardData.checkout_time, cardData.room_number, cardData.serial_number)
                            console.log("read_problem: first "+ cardData.room_number+" checkin: "+ cardData.checkin_time)
                        }
                        else if (c == 2)
                        {
                            console.log("read_problem: second "+ cardData.room_number+" checkin: "+ cardData.checkin_time)
                            let newCard = new Card(cardData.action, cardData.card_type, cardData.checkin_time, cardData.checkout_time, cardData.room_number, cardData.serial_number)
                            if (newCard.room_number !== firstCard.room_number && newCard.checkin_time !== firstCard.checkin_time && newCard.checkout_time !== firstCard.checkout_time) 
                            {
                                let config = new MatDialogConfig()
                                config.data = { "card": newCard }
                                config.width = "60%"
                                dialog.open(ReadCardDialogComponent,config);
                                ref2.unsubscribe()
                                ref.unsubscribe()
                            }
                        }
                        else if (c == 3) 
                        {
                            console.log("read_problem: third "+ cardData.room_number+" checkin: "+ cardData.checkin_time)
                            let newCard = new Card(cardData.action, cardData.card_type, cardData.checkin_time, cardData.checkout_time, cardData.room_number, cardData.serial_number)
                            if (newCard.room_number !== firstCard.room_number && newCard.checkin_time !== firstCard.checkin_time && newCard.checkout_time !== firstCard.checkout_time) 
                            {
                                let config = new MatDialogConfig()
                                config.data = { "card": newCard }
                                config.width = "60%"
                                dialog.open(ReadCardDialogComponent,config);
                                ref2.unsubscribe()
                                ref.unsubscribe()
                            }
                            else
                            {
                                let config = new MatDialogConfig()
                                config.data = { "card": firstCard }
                                config.width = "60%"
                                dialog.open(ReadCardDialogComponent,config);
                                ref2.unsubscribe()
                                ref.unsubscribe()
                            }
                        }
                        
                    })
                }
            }
        })
        this.controlRef.set(CardIssuer.ReadAction)
        // let ref = this.cardRef.valueChanges().subscribe( async (data:any) =>
        // {
        //     if (data) 
        //     {
        //         counter++;
        //         if (counter == 1) 
        //         {
        //             oldRoomNumber = data.room_number
        //         }
        //         else 
        //         {
        //             if (oldRoomNumber != data.room_number) 
        //             {
        //                 let card = new Card(data.action, data.card_type, data.checkin_time, data.checkout_time, data.room_number)
        //                 let config = new MatDialogConfig()
        //                 config.data = { "card": card }
        //                 config.width = "60%"
        //                 dialog.open(ReadCardDialogComponent,config);
        //                 ref.unsubscribe()
        //             }
        //         }
                
        //         // console.log("counter: ", counter+" action "+data.action+" result "+this.action_result)
        //         // if (counter >= 3 && this.action_result && data.action == CardIssuer.NoneAction) 
        //         // {
        //         //     let card = new Card(data.action, data.card_type, data.checkin_time, data.checkout_time, data.room_number)
        //         //     let config = new MatDialogConfig()
        //         //     config.data = { "card": card }
        //         //     config.width = "60%"
        //         //     dialog.open(ReadCardDialogComponent,config);
        //         //     ref.unsubscribe()
        //         // }
        //     }
        //     else 
        //     {
        //         ref.unsubscribe()
        //     }
        // })
        // this.controlRef.set(CardIssuer.ReadAction)
    }

    connect() 
    {
        console.log(this.issuerRef.toString())
        let ref = this.issuerRef.valueChanges().subscribe((data:any) =>
        {
            console.log("Connection Data: ", data)
            if (data) 
            {
                ref.unsubscribe()
                this.isConnected = data.isConnected
                this.action_result = data.action_result
                this.action_error = data.action_error
                return true
            }
            else 
            {
                ref.unsubscribe()
                return false
            }
        })
        this.controlRef.set(CardIssuer.ConnectAction)
    }

    cancelCard() 
    {
        this.clearError()
        let ref = this.cardRef.valueChanges().subscribe((data:any) =>
        {
            console.log("Card Data: ", data)
            if (data) 
            {
                ref.unsubscribe()
                return true
            }
            else 
            {
                ref.unsubscribe()
                return false
            }
        })
        this.controlRef.set(CardIssuer.CancelAction)
    }

    getSuiteRooms(room:ROOMCLASS): ROOMCLASS[] {
        let suiteRooms = []
        if (room.SuiteId != 0) {
            for (let i=0; i<AppComponent.Rooms.length; i++) {
                for (let j =0; j<AppComponent.Rooms[i].length; j++) {
                    if (AppComponent.Rooms[i][j].SuiteId == room.SuiteId) {
                        suiteRooms.push(AppComponent.Rooms[i][j])
                    }
                }
            }
        }
        return suiteRooms;
    }

    getLockNumber(room:ROOMCLASS)
    {
        if (room.SuiteStatus == 0) {
            return room.Building+"."+room.Floor+"."+room.RoomNumber.toString()
        }
        else if (room.SuiteStatus == 1) {
            let suiteRooms = this.getSuiteRooms(room)
            let index = -1
            for (let i=0; i<suiteRooms.length; i++) {
                if (suiteRooms[i].RoomNumber == room.RoomNumber) {
                    index = i
                }
            }
            return room.Building+"."+room.Floor+"."+room.SuiteNumber.toString()+"."+this.roomLetters[index]
        }
        else if (room.SuiteStatus == 2) {
            return room.Building+"."+room.Floor+"."+room.SuiteNumber.toString()
        }
        return room.Building+"."+room.Floor+"."+room.RoomNumber.toString()

        // let index = -1
        // for (let i=0; i<suiteRooms.length; i++) {
        //     if (suiteRooms[i].RoomNumber == room.RoomNumber) {
        //         index = i
        //     }
        // }
        // if (room.SuiteId == 0) {
        //     return room.Building+"."+room.Floor+"."+room.RoomNumber.toString()
        // }
        // else {
        //     return room.Building+"."+room.Floor+"."+room.SuiteNumber.toString()+"."+this.roomLetters[index]
        // }
        
    }

    clearError() 
    {
        this.errorRef.set("")
        this.resultRef.set(true)
    }
  
}
