import { Condition } from "./Condition"
import { Action } from "./Action"
import { AngularFireDatabase, AngularFireList, AngularFireObject } from '@angular/fire/compat/database';
import { ROOMCLASS } from "../ROOMCLASS";

export class Mood 
{
    id:string 
    name:string
    matchType:number
    isEnabled:boolean
    homeId:string
    conditions:Condition[]
    actions:Action[]
    underOperation:boolean = false

    constructor(id:string, name:string, matchType:number,isEnabled:boolean,homeId:string, conditions:Condition[], actions:Action[])
    {
        this.id = id
        this.name = name
        this.matchType = matchType
        this.isEnabled = isEnabled
        this.homeId = homeId
        this.conditions = conditions
        this.actions = actions
        this.underOperation = false
    }

    public static getAllRoomsMoods(db :AngularFireDatabase,rooms:ROOMCLASS[][])
    {
        rooms.forEach((f) => 
        {
            f.forEach((r) =>
            {
                db.list("/" + localStorage.getItem("Hotel") + "/Moods/"+r.RoomNumber+"/").valueChanges().subscribe((moods:any) => 
                {
                    console.log(moods.length)
                    // moods.forEach((mood:any) => 
                    // {
                    //     let id = mood.id
                    //     let name = mood.name
                    //     let matchType = mood.matchType
                    //     let conds:Condition[] = []
                    //     let acts:Action[] = []
                    //     console.log(mood.conditions != undefined +" " + mood.actions != undefined)
                    //     // if (mood.conditions != undefined) 
                    //     // {
                    //     //     mood.conditions.forEach((condition:any,index:number) =>
                    //     //     {
                    //     //         conds.push(new Condition(index, condition.type, condition.deviceId, condition.dp, condition.dpStatus, condition.dpType, condition.loops, condition.time, condition.timeZoneId))
                    //     //     })
                    //     // }
                    //     // if (mood.actions != undefined) 
                    //     // {
                    //     //     mood.actions.forEach((action:any,index:number) =>
                    //     //     {
                    //     //         acts.push(new Action(index, action.deviceId, action.dp, action.value))
                    //     //     })
                    //     // }
                    //     let d = new Mood(id, name, matchType, conds, acts)
                    //     console.log(d)  
                    // })
                })
            })
            
        })
    }

    getMatchType() {
        if (this.matchType == 1) {
            return "OR"
        }
        else if (this.matchType == 2) {
            return "AND"
        }
        else if (this.matchType == 3) {
            return "EXPR"
        }
        else {
            return "Unknown"
        }
    }
}