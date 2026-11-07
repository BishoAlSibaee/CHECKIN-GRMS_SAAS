import { AngularFireDatabase } from "@angular/fire/compat/database"
import { AppComponent } from "./app.component"
import { Mood } from "./Classes/Mood"
import { Reservation } from "./Reservation"
import { ROOMTYPE } from "./ROOMTYPE"
import { Device } from "./Classes/Device"

export class ROOMCLASS {
    Building:any
    CheckInModeTime:any
    CheckOutModeTime:any
    Checkout:any
    Cleanup:any
    CurtainSwitch:any
    DND:any
    DoorSensor:any
    DoorWarning:any
    Facility:any
    Floor:any
    Laundry:any
    LockGateway:any
    LockName:any
    Logo:any
    MiniBarCheck:any
    MotionSensor:any
    PowerSwitch:any
    ReservationNumber:any
    Restaurant:any
    RoomNumber:any
    RoomService:any
    RoomServiceText:any
    RoomType:any
    SOS:any
    ServiceSwitch:any
    SetPointInterval:any
    Status:any
    SuiteId:any
    SuiteNumber:any
    SuiteStatus:any
    Switch1:any
    Switch2:any
    Switch3:any
    Switch4:any
    Tablet:any
    TempSetPoint:any
    Thermostat:any
    WelcomeMessage:any
    ZBGateway:any
    building_id:any
    created_at:any
    curtainStatus:any
    dep:any
    doorStatus:any
    floor_id:any
    guestIs:any
    hotel:any
    id:any
    lock:any
    online:any
    powerStatus:any
    roomStatus:any
    temp:any
    token:any
    selected:any
    loading:any
    message:any
    ClientIn:any
    reservation:Reservation|any
    lockBattery:any
    doorSensorBattery:any
    ACPowerStatus:any

    moods:Mood[] = []
    devices:Device[] = []

    static async getRoomsFromServer() {
        let url = AppComponent.apiUrlRoomsManagement + "getRooms"
        let res = await AppComponent.httpCaler.get<ROOMCLASS[]>(url).toPromise()
        return res
    }

    static async getRoomTypes() {
        let url = AppComponent.apiUrlRoomsManagement + "getRoomTypes"
        let res = await AppComponent.httpCaler.get<ROOMTYPE[]>(url).toPromise()
        return res
    }

    async getRoomReservation() {
        if (this.roomStatus == 2) {
            let url = AppComponent.apiUrlReservation + "getRoomReservation"
            let res = await AppComponent.httpCaler.get<any>(url).toPromise()
            if (res.result = "success") {
                return res.reservation
            }
            else {
                return res.error
            }
        }
        else {
            return "0"
        }
    }

    async powerRoomOff(token:string) {
        let formData = new FormData()
        formData.append("room_id", this.id.toString())
        formData.append("my_token", token)
        let res = await AppComponent.httpCaler.post<any>(AppComponent.apiUrlReservation + "powerOffRoom", formData).toPromise()
        if (res.result == "success") {
            return true
        }
        else {
            return false
        }
    }

    async powerRoomByCard(token:string) {
        let formData = new FormData()
        formData.append("room_id", this.id.toString())
        formData.append("my_token", token)
        let res = await AppComponent.httpCaler.post<any>(AppComponent.apiUrlReservation + "powerOffRoom", formData).toPromise()
        if (res.result == "success") {
            return true
        }
        else {
            return false
        }
    }

    async powerRoomOn(token:string) {
        let formData = new FormData()
        formData.append("room_id", this.id.toString())
        formData.append("my_token", token)
        let res = await AppComponent.httpCaler.post<any>(AppComponent.apiUrlReservation + "poweronRoom", formData).toPromise()
        if (res.result == "success") {
            return true
        }
        else {
            return false
        }
    }

    async addCleanupOrder(token:string) {
        let formData = new FormData()
        formData.append("room_id", this.id.toString())
        formData.append("my_token", token)
        let res = await AppComponent.httpCaler.post<any>(AppComponent.apiUrlReservation + "addCleanupOrder", formData).toPromise()
        if (res.result == "success") {
            return true
        }
        else {
            return res.error
        }
    }

    static searchRoom(rooms:ROOMCLASS[][],roomNumber:number) : ROOMCLASS{
        let result :ROOMCLASS = rooms[0][0]
        for (let i=0;i<rooms.length;i++) {
            for (let j=0;j<rooms[i].length;j++) {
                if (rooms[i][j].RoomNumber == roomNumber) {
                    return rooms[i][j]
                    break
                }
            }
        }
        return result
    }

    public async getRoomMoods(db :AngularFireDatabase) 
    {
        let x = db.list("/" + localStorage.getItem("Hotel") + "/Moods/" + this.RoomNumber + "/").valueChanges()
        x.subscribe((moods:any) => 
        {
            console.log(moods.length)
        })
    }

}
