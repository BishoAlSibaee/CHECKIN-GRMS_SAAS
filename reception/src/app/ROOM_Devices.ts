import { ACModule } from "./ACModule"
import { CurtainModule } from "./CurtainModule"
import { PowerModule } from "./PowerModule"
import { Shutter } from "./Shutter"

export class ROOM_Devices {
    RoomNumber:any
    power:PowerModule = new PowerModule(3)
    ac:ACModule = new ACModule()
    curtain:CurtainModule = new CurtainModule()
    shutter:Shutter = new Shutter(2,2)

    constructor(roomNumber:number) {
        this.RoomNumber = roomNumber
    }
}