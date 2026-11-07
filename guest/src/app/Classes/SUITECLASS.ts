import { __extends } from "tslib"
import { ROOMCLASS } from "../ROOMCLASS"
import { AppComponent } from "../app.component"

export class SUITECLASS
{
    id:number 
    SuiteNumber:number
    Rooms:string
    RoomsId:string
    Hotel:number
    Building:number
    BuildingId:number
    Floor:number
    FloorId:number
    Status:number
    rooms:ROOMCLASS[] = []

    dep:string = ""
    Cleanup:number = 0
    Laundry:number = 0
    DND:number = 0
    Checkout:number = 0
    

    constructor (
        id:number ,
        SuiteNumber:number,
        Rooms:string,
        RoomsId:string,
        Hotel:number,
        Building:number,
        BuildingId:number,
        Floor:number,
        FloorId:number,
        Status:number,
    ) {
        this.id = id
        this.SuiteNumber = SuiteNumber
        this.Building = Building
        this.BuildingId = BuildingId
        this.Floor = Floor
        this.FloorId = FloorId
        this.Hotel = Hotel
        this.Rooms = Rooms
        this.RoomsId = RoomsId
        this.Status = Status
    }

    static async getSuites() {
        let url = AppComponent.apiUrlRoomsManagement + "getSuites"
        let suites = await AppComponent.httpCaler.get<SUITECLASS[]>(url).toPromise()
        return suites
    }

    convertSuiteToRoom():ROOMCLASS {
        let room = new ROOMCLASS()
        room.Building = this.Building
        room.CheckInModeTime = 0
        room.CheckOutModeTime = 0
        room.Checkout = 0
        room.Cleanup = 0
        room.ClientIn = 0
        room.CurtainSwitch = 0
        room.DND = 0
        room.DoorSensor = 0
        room.DoorWarning = 0
        room.Facility = 0
        room.Floor = this.Floor
        room.Laundry = 0
        room.LockGateway = 0
        room.LockName = ""
        room.Logo = ""
        room.MiniBarCheck = 0
        room.MotionSensor = 0
        room.PowerSwitch = 0
        room.ReservationNumber = 0
        room.Restaurant = 0
        room.RoomNumber = this.SuiteNumber
        room.RoomService = 0
        room.RoomServiceText = ""
        room.RoomType = "Suite"
        room.SOS = 0
        room.ServiceSwitch = 0
        room.SetPointInterval = 0
        room.Status = 0
        room.SuiteId = this.id
        room.SuiteNumber = this.SuiteNumber
        if (this.Status = 1) {
            room.SuiteStatus = 2
        }
        else {
            room.SuiteStatus = 1
        }
        room.Switch1 = 0
        room.Switch2 = 0
        room.Switch3 = 0
        room.Switch4 = 0
        room.Tablet = 0
        room.TempSetPoint = 0
        room.Thermostat = 0
        room.WelcomeMessage = ""
        room.ZBGateway = 0
        room.building_id = this.BuildingId
        room.curtainStatus = 0
        room.dep = ""
        room.doorStatus = 0
        room.floor_id = this.FloorId
        room.guestIs = ""
        room.hotel = 1
        room.id = this.id
        room.loading = 0
        room.lock = 0
        room.message = ""
        room.online = 0
        room.powerStatus = 0
        room.reservation = AppComponent.Reservation
        if (this.Status == 1) {
            room.roomStatus = 2
        }
        else {
            room.roomStatus = 1
        }
        room.selected = 0
        room.suite = this
        room.temp = 0
        room.token = ""
        return room
    }
}