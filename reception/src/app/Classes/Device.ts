import { DeviceDP } from "./DeviceDP"

export class Device 
{
    name:string|null
    id:string
    dps:DeviceDP[] = []

    constructor(name:string|null,id:string,dps:DeviceDP[]) 
    {
        this.name = name
        this.id = id
        this.dps = dps
    }
}