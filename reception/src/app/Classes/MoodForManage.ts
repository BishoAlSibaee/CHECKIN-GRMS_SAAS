import { Action } from "./Action";
import { Condition } from "./Condition";
import { Mood } from "./Mood";
import { MoodsManagementOperation } from "./MoodsManagementOperations";

export class MoodForManage extends Mood 
{
    operation:MoodsManagementOperation
    roomNumber:string

    constructor(id:string, name:string, matchType:number,isEnabled:boolean,homeId:string, conditions:Condition[], actions:Action[],operation:MoodsManagementOperation,roomNumber:string) 
    {
        super(id,name,matchType,isEnabled,homeId,conditions,actions)
        this.operation = operation
        this.roomNumber = roomNumber
    }
}