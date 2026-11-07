export class Condition 
{
    number:number
    type:string

    // device
    deviceId:string
    dp:string
    dpStatus:string
    dpType:string
    deviceName:string
    operator:string

    // schedule
    loops:string
    time:string
    timeZoneId:string



    constructor(number:number, type:string, deviceId?:string, dp?:string, dpStatus?:string, dpType?:string, deviceName?:string,operator?:string, loops?:string, time?:string, timeZoneId?:string)
    {
        this.number = number
        this.type = type
        this.deviceId = deviceId || ''
        this.dp = dp || ''
        this.dpStatus = dpStatus || ''
        this.dpType = dpType || ''
        this.deviceName = deviceName || ''
        this.loops = loops || ''
        this.time = time || ''
        this.timeZoneId = timeZoneId || ''
        this.operator = operator || ''
    }

}