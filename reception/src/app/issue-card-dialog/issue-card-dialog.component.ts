import { Component, Inject } from '@angular/core';
import { AppComponent } from '../app.component';
import { MAT_DIALOG_DATA, MatDialog, MatDialogRef } from '@angular/material/dialog';
import { Reservation } from '../Reservation';
import { ROOMCLASS } from '../ROOMCLASS';
import { AngularFireDatabase } from '@angular/fire/compat/database';
import { Translates } from '../Translates';
import { Languages } from '../Languages';
import { Reference } from '@angular/fire/compat/storage/interfaces';
import { CardIssuer } from '../Classes/CardIssuer';
import { Card } from '../Classes/Card';
import { PROJECTVARIABLES } from '../PROJECTVARIABLES';

@Component({
  selector: 'app-issue-card-dialog',
  templateUrl: './issue-card-dialog.component.html',
  styleUrls: ['./issue-card-dialog.component.css']
})
export class IssueCardDialogComponent 
{

  DarkColor = AppComponent.DarkColor
  reservation : Reservation
  suiteRoomsHidden = false
  additionalRoomsHidden = false
  AdditionalRooms :ROOMCLASS[] = []
  SuiteRooms :ROOMCLASS[] = []
  Room:ROOMCLASS
  translates:Translates
  LANGUAGE:Languages = Languages.en
  issuersRef
  cardIssuers: CardIssuer[] = []

  constructor
  (
    private ref: MatDialogRef<IssueCardDialogComponent>,
    @Inject(MAT_DIALOG_DATA) public data : any,
    private db: AngularFireDatabase,
    public dialog:MatDialog
  ) 
  { 
    this.reservation = data.reservation
    this.Room = data.room
    this.translates = new Translates()
    this.issuersRef = this.db.list(localStorage.getItem("Hotel")+"/CardIssuers/");
  }

  ngOnInit(): void 
  {
    console.log(navigator.userAgent)
    console.log(navigator.platform)
    console.log(navigator.language)
    console.log(navigator.credentials)
    this.getAdditionalRooms()
    this.getCardIssuers()
  }

  closeDialog() 
  {
    this.ref.close()
  }

  getActionResult(issuer:CardIssuer) 
  {
    if (issuer.action_result) 
    {
      return ""
    }
    else 
    {
      return "failed"
    }
  }

  getLoading(issuer:CardIssuer) 
  {
    if (issuer.currentAction == CardIssuer.NoneAction) 
    {
      return false
    }
    else 
    {
      return true
    }
  }

  getTranslation(key: string): string 
  {
    return this.translates.getTranslation(key, localStorage.getItem("Language") || "en");
  }

  setRoomOrSuite(rrr:number) 
  {
    let text = "";
    if (rrr == 1) 
    {
      text = "Room Number " + this.reservation.RoomNumber;
    }
    else if (rrr == 2) 
    {
      text = "Suite Number " + this.reservation.RoomNumber;
    }
    return text
  }

  getAdditionalRooms() 
  {
    if (this.reservation.MultiRooms == 1) 
    {
      let reemsString: string = this.reservation.AddRoomId
      let rooms = reemsString.split("-")
      for (let u = 0; u < rooms.length; u++) 
      {
        for (let i = 0; i < AppComponent.Rooms.length; i++) 
        {
          for (let j = 0; j < AppComponent.Rooms[i].length; j++) 
          {
            if (AppComponent.Rooms[i][j].id == rooms[u]) 
            {
              this.AdditionalRooms.push(AppComponent.Rooms[i][j])
            }
          }
        }
      }

      if (this.AdditionalRooms.length > 0) 
      {
        this.additionalRoomsHidden = true
      }
      else 
      {
        this.additionalRoomsHidden = false
      }
    }
    if (this.reservation.RoomOrSuite == 2) 
    {
      let Suite
      for (let i = 0; i < AppComponent.Suites.length; i++) 
      {
        for (let j = 0; j < AppComponent.Suites[i].length; j++) 
        {
          if (AppComponent.Suites[i][j].id == this.Room.SuiteId) 
          {
            Suite = AppComponent.Suites[i][j];
          }
        }
      }
      let reemsString:string = ""
      Suite != null ? reemsString= Suite.RoomsId:null
      let rooms = reemsString.split("-");
      for (let u = 0; u < rooms.length; u++) 
      {
        for (let i = 0; i < AppComponent.Rooms.length; i++) 
        {
          for (let j = 0; j < AppComponent.Rooms[i].length; j++) 
          {
            if (AppComponent.Rooms[i][j].id == rooms[u]) 
            {
              this.SuiteRooms.push(AppComponent.Rooms[i][j]);
            }
          }
        }
      }
      if (this.SuiteRooms.length > 0) 
      {
        this.suiteRoomsHidden = true
      }
      else 
      {
        this.suiteRoomsHidden = false
      }
    }
  }

  getCardIssuers() 
  {
    console.log(this.issuersRef.toString()) 
    let x = this.issuersRef.valueChanges().subscribe( async (issuers:any) => {
      this.cardIssuers = []
        issuers.forEach((issuer:any) => {
          this.cardIssuers.push(new CardIssuer(issuer.name,"",true, issuer.active, issuer.card_type, this.db))
        });
        x.unsubscribe()
      this.cardIssuers.forEach((issuer:CardIssuer) => { issuer.freeCard()})
      this.cardIssuers.forEach((issuer:CardIssuer) => {
        issuer.setIssuerListener(this.db)
      });
    })
  }

  issueCard(issuer:CardIssuer) 
  {
    issuer.issueCard(new Card(CardIssuer.NoneAction, "5", this.reservation.StartDate, this.reservation.EndDate+" "+AppComponent.ProjectVariables.CheckoutTime,this.getLockNumber(this.Room),""))
  }

  readCard(issuer:CardIssuer)
  {
    issuer.readCard(this.dialog)
  }

  cancelCard(issuer:CardIssuer) 
  {
    issuer.cancelCard()
  }

  connect(issuer:CardIssuer)
  {
    issuer.connect()
  }

  stop(issuer:CardIssuer)
  {
    issuer.freeCard()
  }

  getLockNumber(room:ROOMCLASS)
  {
    return room.Building+"."+room.Floor+"."+room.RoomNumber.toString()
  }

}
