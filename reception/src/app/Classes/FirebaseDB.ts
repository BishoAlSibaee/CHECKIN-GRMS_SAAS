import { AngularFireDatabase } from '@angular/fire/compat/database';
import { ROOMCLASS } from '../ROOMCLASS';
import { Mood } from './Mood';
import { MoodForManage } from './MoodForManage';
import { MoodsManagementOperation } from './MoodsManagementOperations';

export class FirebaseDB 
{
    public db: AngularFireDatabase
    project:string|null


    constructor
    (
        private dbdb:AngularFireDatabase,
        project:string|null
    )
    {
        this.db = dbdb;
        this.project = project
    }

    public getIssuersReference() 
    {
        return this.db.list(this.project+"/CardIssuers/");
    }
    public getRoomMoodsReference(room:ROOMCLASS) 
    {
        return this.db.list("/" + this.project + "/Moods/" + room.RoomNumber + "/")
    }
    public getMoodsManagementReference() 
    {
        return this.db.object("/" + this.project + "/MoodsManagement/")
    }
    public getMoodsManagementReferenceForList() 
    {
        return this.db.list("/" + this.project + "/MoodsManagement/")
    }
    public getDevicesDataReferenceForList() 
    {
        return this.db.list("/" + this.project + "/DevicesData/")
    }
    public getRoomDevicesData(room:ROOMCLASS) 
    {
        return this.db.list("/" + this.project + "/DevicesData/"+room.RoomNumber+"/")
    }
    public getRoomDevicesDataObj(room:ROOMCLASS) 
    {
        return this.db.object("/" + this.project + "/DevicesData/"+room.RoomNumber+"/")
    }
    public getMoodCreationReference(mood:MoodForManage) 
    {
        return this.db.object("/" + this.project + "/MoodsManagement/"+mood.name)
    }
    public sendMoodForDelete(mood:Mood) 
    {
        let moodRef = this.db.object("/" + this.project + "/MoodsManagement/"+mood.name)
        let name = mood.name
        const match = name.match(/^\d+/);
        if (match) {
            const roomNumber = match[0];
            console.log(roomNumber);
            moodRef.set(new MoodForManage(mood.id,mood.name,mood.matchType,mood.isEnabled,mood.homeId,mood.conditions,mood.actions,MoodsManagementOperation.delete,roomNumber))
        }
    }
    public sendMoodForEnable(mood:Mood) 
    {
        let moodRef = this.db.object("/" + this.project + "/MoodsManagement/"+mood.name)
        let name = mood.name
        const match = name.match(/^\d+/);
        if (match) {
            const roomNumber = match[0];
            console.log(roomNumber); // 102
            moodRef.set(new MoodForManage(mood.id,mood.name,mood.matchType,mood.isEnabled,mood.homeId,mood.conditions,mood.actions,MoodsManagementOperation.enable,roomNumber))
        }
    }
    public sendMoodForDisable(mood:Mood) 
    {
        let moodRef = this.db.object("/" + this.project + "/MoodsManagement/"+mood.name)
        let name = mood.name
        const match = name.match(/^\d+/);
        if (match) {
            const roomNumber = match[0];
            console.log(roomNumber); // 102
            moodRef.set(new MoodForManage(mood.id,mood.name,mood.matchType,mood.isEnabled,mood.homeId,mood.conditions,mood.actions,MoodsManagementOperation.disable,roomNumber))
        }
    }
    public sendMoodForEdit(mood:Mood) 
    {
        let moodRef = this.db.object("/" + this.project + "/MoodsManagement/"+mood.name)
        let name = mood.name
        const match = name.match(/^\d+/);
        if (match) {
            const roomNumber = match[0];
            console.log(roomNumber); // 102
            moodRef.set(new MoodForManage(mood.id,mood.name,mood.matchType,mood.isEnabled,mood.homeId,mood.conditions,mood.actions,MoodsManagementOperation.edit,roomNumber))
        }
    }
    
}