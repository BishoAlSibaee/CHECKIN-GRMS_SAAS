import { HttpClient } from '@angular/common/http';
import { Component } from '@angular/core';
import { MatDialog, MatDialogConfig, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { animationFrameScheduler } from 'rxjs';
import { AppComponent } from '../app.component';
import { CHECKIN_ACTIONS } from '../CHECIKIN_ACTIONS';
import { CHECKOUT_ACTIONS } from '../CHECKOUT_ACTIONS';
import { CLIENT_BACK_ACTIONS } from '../CLIENT_BACK_ACTIONS';
import { LoadingDialogComponent } from '../Dialogs/loading-dialog/loading-dialog.component';
import { UserDialogComponent } from '../user-dialog/user-dialog.component';
import { SelectMyCardIssuerComponent } from '../select-my-card-issuer/select-my-card-issuer.component';
import { CardIssuer } from '../Classes/CardIssuer';
import { AngularFireDatabase } from '@angular/fire/compat/database';

@Component({
  selector: 'app-project-settings',
  templateUrl: './project-settings.component.html',
  styleUrls: ['./project-settings.component.css']
})
export class ProjectSettingsComponent {

  DarkColor:string
  CurrentSetpointTemperature:number|any
  NewTemperature:number|any
  CurrentTempWaitTime:number|any
  NewTempWaitTime:number|any
  CurrentDoorWarningWaitTime:number|any
  NewDoorWarningWaitTime:number|any
  CurrentCheckinModeTime:number|any
  NewCheckinModeTime:number|any
  CurrentHKPrepareTime:number|any
  NewHKPrepareTime:number|any
  CheckinActions:CHECKIN_ACTIONS
  CheckinActionsOld:CHECKIN_ACTIONS
  CheckoutActions:CHECKOUT_ACTIONS
  CheckoutActionsOld:CHECKOUT_ACTIONS
  ClientBackActions:CLIENT_BACK_ACTIONS
  ClientBackActionsOld:CLIENT_BACK_ACTIONS
  CurrentCheckoutModeTime:number|any
  NewCheckoutModeTime:number|any
  ACActive:boolean
  ACActiveOld:boolean
  CheckinModeActive:boolean
  CheckinModeActiveOLd:boolean
  CheckoutModeActive:boolean
  CheckoutModeActiveOld:boolean
  PoweroffClientIn:boolean
  PoweroffClientInOld:boolean
  PoweroffAfterHKFinish:boolean
  PoweroffAfterHKFinishOld:boolean
  acHidden:boolean = true
  curtainBtnHidden:boolean = true
  doorBtnHidden:boolean = true
  GuestApp:boolean
  GuestAppOld:boolean
  // the power scenario of the control device (it is not used when a power saver with a card reader is installed)
  PowerScenarioActive:boolean = true
  PowerScenarioActiveOld:boolean = true
  PowerScenarioBookedOnly:boolean = true
  PowerScenarioBookedOnlyOld:boolean = true
  powerSaverInstalled:boolean = false
  checkoutTime=""
  cardEncoder:string|null = null
  cardIssuer:CardIssuer|null = null



  constructor
  (
    private client: HttpClient,
    private dialog: MatDialog,
    private router: Router,
    public db: AngularFireDatabase,
  )
  {
    this.DarkColor = AppComponent.DarkColor
    this.CurrentSetpointTemperature = this.NewTemperature  = AppComponent.ProjectVariables.Temp 
    this.CurrentTempWaitTime = this.NewTempWaitTime = AppComponent.ProjectVariables.Interval
    this.CurrentDoorWarningWaitTime = this.NewDoorWarningWaitTime = AppComponent.ProjectVariables.DoorWarning
    this.CurrentCheckinModeTime = this.NewCheckinModeTime = AppComponent.ProjectVariables.CheckInModeTime
    this.CurrentCheckoutModeTime = this.NewCheckoutModeTime = AppComponent.ProjectVariables.CheckOutModeTime
    this.CurrentHKPrepareTime = this.NewHKPrepareTime = AppComponent.ProjectVariables.HKCleanupTime
    this.CheckinActions = new CHECKIN_ACTIONS()
    this.CheckinActionsOld = new CHECKIN_ACTIONS()
    this.CheckoutActions = new CHECKOUT_ACTIONS()
    this.CheckoutActionsOld = new CHECKOUT_ACTIONS()
    this.ClientBackActions = new CLIENT_BACK_ACTIONS()
    this.ClientBackActionsOld = new CLIENT_BACK_ACTIONS()
    if (AppComponent.ProjectVariables.ACSenarioActive == 1) {
      this.ACActive = true
      this.ACActiveOld = true
    }
    else {
      this.ACActive = false
      this.ACActiveOld = false
    }
    if (AppComponent.ProjectVariables.CheckinModeActive == 1) {
      this.CheckinModeActive = true
      this.CheckinModeActiveOLd = this.CheckinModeActive
    }
    else {
      this.CheckinModeActive = false
      this.CheckinModeActiveOLd = this.CheckinModeActive
    }
    if (AppComponent.ProjectVariables.CheckoutModeActive == 1) {
      this.CheckoutModeActive = true
      this.CheckoutModeActiveOld = this.CheckoutModeActive
    }
    else {
      this.CheckoutModeActive = false
      this.CheckoutModeActiveOld = this.CheckoutModeActive
    }
    if (AppComponent.ProjectVariables.PoweroffClientIn == 1) {
      this.PoweroffClientIn = true
      this.PoweroffClientInOld = true
    }
    else {
      this.PoweroffClientIn = false
      this.PoweroffClientInOld = false
    }
    if (AppComponent.ProjectVariables.PoweroffAfterHK == 1) {
      this.PoweroffAfterHKFinish = true
      this.PoweroffAfterHKFinishOld = true
    }
    else {
      this.PoweroffAfterHKFinish = false
      this.PoweroffAfterHKFinishOld = false
    }
    this.powerSaverInstalled = AppComponent.ProjectVariables.PowerSaver == 1
    this.PowerScenarioActive = AppComponent.ProjectVariables.PowerScenarioActive != 0
    this.PowerScenarioActiveOld = this.PowerScenarioActive
    this.PowerScenarioBookedOnly = AppComponent.ProjectVariables.PowerScenarioBookedOnly != 0
    this.PowerScenarioBookedOnlyOld = this.PowerScenarioBookedOnly
    if (AppComponent.ProjectVariables.GuestApp == 1) {
      this.GuestApp = true
      this.GuestAppOld = true
    }
    else {
      this.GuestApp = false
      this.GuestAppOld = false
    }
    if (AppComponent.ProjectVariables.CheckinActions != null && AppComponent.ProjectVariables.CheckinActions != undefined && AppComponent.ProjectVariables.CheckinActions != "") {
      this.CheckinActions = JSON.parse(AppComponent.ProjectVariables.CheckinActions)
      this.CheckinActionsOld = JSON.parse(AppComponent.ProjectVariables.CheckinActions)
    }
    if (AppComponent.ProjectVariables.CheckoutActions != null && AppComponent.ProjectVariables.CheckoutActions != undefined && AppComponent.ProjectVariables.CheckoutActions != "") {
      this.CheckoutActions = JSON.parse(AppComponent.ProjectVariables.CheckoutActions)
      this.CheckoutActionsOld = JSON.parse(AppComponent.ProjectVariables.CheckoutActions)
    }
    if (AppComponent.ProjectVariables.OnClientBack != null && AppComponent.ProjectVariables.OnClientBack != undefined && AppComponent.ProjectVariables.OnClientBack != "") {
      this.ClientBackActions = JSON.parse(AppComponent.ProjectVariables.OnClientBack)
      this.ClientBackActionsOld = JSON.parse(AppComponent.ProjectVariables.OnClientBack)
    }
    this.hideNotInstalledOptions()
    this.cardEncoder = localStorage.getItem("CardIssuer")
    console.log("encoder is: "+this.cardEncoder)
    if (this.cardEncoder != null) {
      AppComponent.cardIssuers.forEach((iss)=>{
        if (iss.name == this.cardEncoder) {
          this.cardIssuer = iss
        }
      })
      console.log("issuer is: "+this.cardIssuer?.name)
    }
    
  }

  goback() {
    this.router.navigate(['mainPage'])
  }

  hideNotInstalledOptions() {
    let doors = 0
    let curtains = 0
    let thermo = 0
    for (let i = 0; i < AppComponent.Rooms.length; i++) {
      for (let j = 0; j < AppComponent.Rooms[i].length; j++) {
        if (AppComponent.Rooms[i][j].CurtainSwitch > 0) {
          curtains++;
        }
        if (AppComponent.Rooms[i][j].DoorSensor > 0) {
          doors++;
        }
        if (AppComponent.Rooms[i][j].Thermostat > 0) {
          thermo++;
        }
      }
    }
    if (curtains == 0) {
      this.curtainBtnHidden = false
    }
    else {
      this.curtainBtnHidden = true
    }
    if (doors == 0) {
      this.doorBtnHidden = false
    }
    else {
      this.doorBtnHidden = true
    }
    if (thermo == 0) {
      this.acHidden = false
    }
    else {
      this.acHidden = true
    }
  }

  saveAcChanges() {
    let op1 = true
    let op2 = true
    let op3 = true
    let error1:string = ""
    let error2:string = ""
    let error3:string = ""
    let loading: MatDialogRef<LoadingDialogComponent, any> | undefined = undefined
    if (this.ACActive != this.ACActiveOld) {
      op1 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setACSenarioActive"
      let params = new FormData()
      if (this.ACActive) {
        params.append("new_status", "1")
      }
      else {
        params.append("new_status", "0")
      }
      params.append("my_token",AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        if (loading != undefined) {
          loading.close()
        }
        if (result.result == "success") {
          if (this.ACActive) {
            this.ACActiveOld = true
          }
          else {
            this.ACActiveOld = false
          }
          op1 = true
          if (op1 && op2 && op3) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
          }
        }
        else {
          op1 = false
          error1 = result.error
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }
      },error:(e)=>{
        if (loading != undefined) {
          loading.close()
        }
        op1 = false
        error1 = e
        if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
        }
      }})
    }

    if (this.CurrentTempWaitTime != this.NewTempWaitTime) {
      op2 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setSetPointInterval"
      let params = new FormData()
      params.append("setpoint_interval",this.NewTempWaitTime)
      params.append("my_token",AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
          if (loading != undefined) {
            loading.close()
          }
          if (result.result == "success") {
            op2 = true
            this.CurrentTempWaitTime = this.NewTempWaitTime
            if (op1 && op2 && op3) {
              this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
            }
          }
          else {
            op2 = false
            error2 = result.error
            if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
              this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
            }
          }
        },error:(e)=>{
          if (loading != undefined) {
            loading.close()
          }
          op2 = false
          error2 = e
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }})
    }

    if (this.CurrentSetpointTemperature != this.NewTemperature) {
      op3 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setTemperatureSetPoint"
      let params = new FormData()
      params.append("new_temp", this.NewTemperature)
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        if (loading != undefined) {
          loading.close()
        }
        if (result.result == "success") {
          this.CurrentSetpointTemperature = this.NewTemperature
          op3 = true
          if (op1 && op2 && op3) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
          }
        }
        else {
          op3 = false
          error3 = result.error
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }
      },error:(e)=>{
        if (loading != undefined) {
          loading.close()
        }
        op3 = false
        error3 = e
        if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
        }
      }})
    }
  }

  saveCheckinModeChanges() {
    let op1 = true
    let op2 = true
    let op3 = true
    let error1:string = ""
    let error2:string = ""
    let error3:string = ""
    let loading: MatDialogRef<LoadingDialogComponent, any> | undefined = undefined

    if (this.CheckinModeActive != this.CheckinModeActiveOLd) {
      op1 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setCheckinModeActive"
      let params = new FormData()
      if (this.CheckinModeActive) {
        params.append("new_status", "1")
      }
      else {
        params.append("new_status", "0")
      }
      params.append("my_token",AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        if (loading != undefined) {
          loading.close()
        }
        if (result.result == "success") {
          op1 = true
          this.CheckinModeActiveOLd = this.CheckinModeActive
          if (op1 && op2 && op3) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
          }
        }
        else {
          op1 = false
          error1 = result.error
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }
      },error:(e)=>{
        if (loading != undefined) {
          loading.close()
        }
        op1 = false
        error1 = e
        if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
        }
      }})
    }

    if (this.CurrentCheckinModeTime != this.NewCheckinModeTime) {
      op2 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setCheckinModeDuration"
      let params = new FormData()
      params.append("duration", this.NewCheckinModeTime)
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        if (loading != undefined) {
          loading.close()
        }
        if (result.result == "success") {
          op2 = true
          this.CurrentTempWaitTime = this.NewCheckinModeTime
          if (op1 && op2 && op3) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
          }
        }
        else {
          op2 = false
          error2 = result.error
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }
      },error:(e)=>{
        if (loading != undefined) {
          loading.close()
        }
        op2 = false
        error2 = e
        if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
        }
      }})
    }

    if (this.CheckinActionsOld.power != this.CheckinActions.power || this.CheckinActionsOld.lights != this.CheckinActions.lights || this.CheckinActionsOld.curtain != this.CheckinActions.curtain || this.CheckinActionsOld.ac != this.CheckinActions.ac || this.CheckinActionsOld.onFirstDoorOpen != this.CheckinActions.onFirstDoorOpen) {
      op3 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setCheckinModeActions"
      let params = new FormData()
      params.append("new_actions", JSON.stringify(this.CheckinActions))
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        if (loading != undefined) {
          loading.close()
        }
        if (result.result == "success") {
          op3 = true
          this.CheckinActionsOld.power = this.CheckinActions.power
          this.CheckinActionsOld.lights = this.CheckinActions.lights
          this.CheckinActionsOld.curtain = this.CheckinActions.curtain
          this.CheckinActionsOld.ac = this.CheckinActions.ac
          this.CheckinActionsOld.onFirstDoorOpen = this.CheckinActions.onFirstDoorOpen
          if (op1 && op2 && op3) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
          }
        }
        else {
          op3 = false
          error2 = result.error
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }
      },error:(e)=>{
        if (loading != undefined) {
          loading.close()
        }
        op3 = false
        error2 = e
        if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
        }
      }})
    }
  }

  saveCheckoutModeChanges() {
    let op1 = true
    let op2 = true
    let op3 = true
    let error1:string = ""
    let error2:string = ""
    let error3:string = ""
    let loading: MatDialogRef<LoadingDialogComponent, any> | undefined = undefined

    if (this.CheckoutModeActive != this.CheckoutModeActiveOld) {
      op1 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setCheckoutModeActive"
      let params = new FormData()
      if (this.CheckoutModeActive) {
        params.append("new_status", "1")
      }
      else {
        params.append("new_status", "0")
      }
      params.append("my_token",AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        if (loading != undefined) {
          loading.close()
        }
        if (result.result == "success") {
          op1 = true
          this.CheckoutModeActiveOld = this.CheckoutModeActive
          if (op1 && op2 && op3) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
          }
        }
        else {
          op1 = false
          error1 = result.error
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }
      },error:(e)=>{
        if (loading != undefined) {
          loading.close()
        }
        op1 = false
        error1 = e
        if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
        }
      }})
    }

    if (this.CurrentCheckoutModeTime != this.NewCheckoutModeTime) {
      op2 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setCheckoutModeDuration"
      let params = new FormData()
      params.append("duration", this.NewCheckoutModeTime)
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        if (loading != undefined) {
          loading.close()
        }
        if (result.result == "success") {
          op2 = true
          this.CurrentCheckoutModeTime = this.NewCheckoutModeTime
          if (op1 && op2 && op3) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
          }
        }
        else {
          op2 = false
          error2 = result.error
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }
      },error:(e)=>{
        if (loading != undefined) {
          loading.close()
        }
        op2 = false
        error2 = e
        if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
        }
      }})
    }

    if (this.CheckoutActionsOld.power != this.CheckoutActions.power || this.CheckoutActionsOld.lights != this.CheckoutActions.lights || this.CheckoutActionsOld.ac != this.CheckoutActions.ac || this.CheckoutActionsOld.curtain != this.CheckoutActions.curtain) {
      op3 = false
      if (loading == undefined) {
        loading = this.dialog.open(LoadingDialogComponent)
      }
      let url = AppComponent.apiUrlReservation + "setCheckoutModeActions"
      let params = new FormData()
      params.append("new_actions", JSON.stringify(this.CheckoutActions))
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        if (loading != undefined) {
          loading.close()
        }
        if (result.result == "success") {
          op3 = true
          this.CheckoutActionsOld.power = this.CheckoutActions.power
          this.CheckoutActionsOld.lights = this.CheckoutActions.lights
          this.CheckoutActionsOld.ac = this.CheckoutActions.ac
          this.CheckoutActionsOld.curtain = this.CheckoutActions.curtain
          if (op1 && op2 && op3) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
          }
        }
        else {
          op3 = false
          error2 = result.error
          if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
          }
        }
      },error:(e)=>{
        if (loading != undefined) {
          loading.close()
        }
        op3 = false
        error2 = e
        if ( (op1 || error1 != "") && (op2 || error2 != "") && (op3 || error3 != "")) {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: error1 +" "+ error2 +" "+ error3}})
        }
      }})
    }

  }

  saveDoorWarningChanges() {

    if (this.NewDoorWarningWaitTime != this.CurrentDoorWarningWaitTime) {
      let url = AppComponent.apiUrlReservation + "setDoorsWarningInterval"
      let params = new FormData()
      params.append("door_interval", this.NewDoorWarningWaitTime)
      params.append("my_token", AppComponent.MyToken)
      let loading = this.dialog.open(LoadingDialogComponent)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          this.CurrentDoorWarningWaitTime = this.NewDoorWarningWaitTime
          this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error}})

        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Tempreture Set Failed ' + e}})
      }})
    }
  }

  savePoweroffClientinChanges() {
    if (this.PoweroffClientIn != this.PoweroffClientInOld) {
      let url = AppComponent.apiUrlReservation + "setClientInPowerOff"
      let params = new FormData()
      let x = 0
      if (this.PoweroffClientIn) {
        x =1
      }
      else {
        x=0
      }
      params.append("new_status", x.toString())
      params.append("my_token", AppComponent.MyToken)
      let loading = this.dialog.open(LoadingDialogComponent)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          if (this.PoweroffClientIn) {
            this.PoweroffClientInOld = true
          }
          else {
            this.PoweroffClientInOld = false
          }
          this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error}})

        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Tempreture Set Failed ' + e}})
      }})
    }
  }

  savePoweroffAfterHKChanges() {
    if (this.PoweroffAfterHKFinish != this.PoweroffAfterHKFinishOld) {
      let url = AppComponent.apiUrlReservation + "setPoweroffAfterHK"
      let params = new FormData()
      let x = 0
      if (this.PoweroffAfterHKFinish) {
        x =1
      }
      else {
        x=0
      }
      params.append("new_status", x.toString())
      params.append("my_token", AppComponent.MyToken)
      let loading = this.dialog.open(LoadingDialogComponent)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          if (this.PoweroffAfterHKFinish) {
            this.PoweroffAfterHKFinishOld = true
          }
          else {
            this.PoweroffAfterHKFinishOld = false
          }
          this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error}})

        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: 'Error ', theMessage: 'Tempreture Set Failed ' + e}})
      }})
    }
  }

  saveClientBackActionsChanges() {
    if (this.ClientBackActions.curtain != this.ClientBackActionsOld.curtain || this.ClientBackActions.lights != this.ClientBackActionsOld.lights || this.ClientBackActions.ac != this.ClientBackActionsOld.ac) {
      let url = AppComponent.apiUrlReservation + "setClientBackActions"
      let params = new FormData()
      params.append("new_actions", JSON.stringify(this.ClientBackActions))
      params.append("my_token", AppComponent.MyToken)
      let loading = this.dialog.open(LoadingDialogComponent)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          this.ClientBackActionsOld.lights = this.ClientBackActions.lights
          this.ClientBackActionsOld.curtain = this.ClientBackActions.curtain
          this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error}})
        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: e}})

      }})
    }
    else {
      this.dialog.open(UserDialogComponent, { data: { title: 'No Changes', theMessage: "no changes to save"}})
    }
  }

  saveHKPrepareTime() {
    if (this.CurrentHKPrepareTime != this.NewHKPrepareTime) {
      let loading = this.dialog.open(LoadingDialogComponent)
      let url = AppComponent.apiUrlReservation + "setHKPrepareTime"
      let params = new FormData()
      params.append("new_time", this.NewHKPrepareTime)
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(url, params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          this.CurrentHKPrepareTime = this.NewHKPrepareTime
          this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error}})
        }
      },error:(e)=>{
        loading.close()
        this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: e}})
      }})
    }
    

  }

  // the two settings of the power scenario are saved one after the other
  savePowerScenario() {
    let changes: { what: string, value: boolean }[] = []
    if (this.PowerScenarioActive != this.PowerScenarioActiveOld) {
      changes.push({ what: "setPowerScenarioActive", value: this.PowerScenarioActive })
    }
    if (this.PowerScenarioBookedOnly != this.PowerScenarioBookedOnlyOld) {
      changes.push({ what: "setPowerScenarioBookedOnly", value: this.PowerScenarioBookedOnly })
    }
    if (changes.length == 0) {
      return
    }
    let loading = this.dialog.open(LoadingDialogComponent)
    const next = (index: number) => {
      if (index >= changes.length) {
        loading.close()
        this.PowerScenarioActiveOld = this.PowerScenarioActive
        this.PowerScenarioBookedOnlyOld = this.PowerScenarioBookedOnly
        AppComponent.ProjectVariables.PowerScenarioActive = this.PowerScenarioActive ? 1 : 0
        AppComponent.ProjectVariables.PowerScenarioBookedOnly = this.PowerScenarioBookedOnly ? 1 : 0
        this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage: 'changes saved successfully' } })
        return
      }
      let params = new FormData()
      params.append("new_status", changes[index].value ? "1" : "0")
      params.append("my_token", AppComponent.MyToken)
      this.client.post<any>(AppComponent.apiUrlReservation + changes[index].what, params).subscribe({
        next: (result) => {
          if (result.result == "success") {
            next(index + 1)
          }
          else {
            loading.close()
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error } })
          }
        }, error: (e) => {
          loading.close()
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: String(e.message ?? e) } })
        }
      })
    }
    next(0)
  }

  saveGuestApp() {
    if (this.GuestApp != this.GuestAppOld) {
      let url = AppComponent.apiUrlReservation + "setGuestAppActive"
      let params = new FormData()
      if (this.GuestApp) {
        params.append("new_status", "1")
      }
      else {
        params.append("new_status", "0")
      }
      params.append("my_token", AppComponent.MyToken)
      let loading = this.dialog.open(LoadingDialogComponent)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          if (this.GuestApp) {
            this.GuestAppOld = true
          }
          else {
            this.GuestAppOld = false
          }
          this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
        }
        else {
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error}})
        }
      },error:(e)=>{
          loading.close()
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: e.getMessage()}})
      }})
    }
  }

  saveCheckoutTime() {
    let url = AppComponent.apiUrlReservation + "setCheckoutTime"
      let params = new FormData()
      params.append("new_time", this.checkoutTime)
      params.append("my_token", AppComponent.MyToken)
      let loading = this.dialog.open(LoadingDialogComponent)
      this.client.post<any>(url,params).subscribe({next:(result)=>{
        loading.close()
        if (result.result == "success") {
          this.dialog.open(UserDialogComponent, { data: { title: 'Done', theMessage:'changes saved successfully'}})
        }
        else {
          if (typeof result.error == "object") {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error.new_time}})
          }
          else {
            this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: result.error}})
          }
        }
      },error:(e)=>{
          loading.close()
          this.dialog.open(UserDialogComponent, { data: { title: 'Failed', theMessage: e}})
      }})
  }

  setCardEncoder() {
    let config = new MatDialogConfig()
    config.width = "60%"
    config.data = AppComponent.cardIssuers
    let d = this.dialog.open(SelectMyCardIssuerComponent, config)
    d.afterClosed().subscribe((result:any) => {
      console.log("selected issuer "+result)
      console.log(result)
      if (result != null) 
      {
        this.cardIssuer = new CardIssuer(result.name,"",true, result.active, result.card_type, this.db)
        localStorage.setItem('CardIssuer', this.cardIssuer.name)
        this.cardEncoder = this.cardIssuer.name
        this.cardIssuer.freeCard()
        this.cardIssuer.setIssuerListener(this.db)
      }
    })
  }

}
