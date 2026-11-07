import { DeviceDPBoolData } from "./DeviceDPBoolData"
import { DeviceDPEnumData } from "./DeviceDPEnumData"
import { DeviceDPValueData } from "./DeviceDPValueData"

export class DeviceDP 
{
    name:string 
    type:DpType
    dpId:number

    dataBool:DeviceDPBoolData|null
    dataEnum:DeviceDPEnumData|null
    dataValue:DeviceDPValueData|null

    selected:boolean = false

    constructor(dpId:number, name:string,type:DpType,dataBool:DeviceDPBoolData|null,dataEnum:DeviceDPEnumData|null,dataValue:DeviceDPValueData|null) 
    {
        this.dpId = dpId
        this.name = name
        this.type = type
        this.dataBool = dataBool
        this.dataEnum = dataEnum
        this.dataValue = dataValue
    }
}

enum DpType 
{
    bool,
    value,
    enum
}