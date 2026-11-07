import { AngularFireObject } from "@angular/fire/compat/database";

export class CurtainModule {
    control:any

    openCurtain(reference:AngularFireObject<any>) {
        reference.set("open").then(()=>{
            this.control = "open"
        },(error)=>{
            console.log(error)
        })
    }

    closeCurtain(reference:AngularFireObject<any>) {
        reference.set("close").then(()=>{
            this.control = "close"
        },(error)=>{
            console.log(error)
        })
    }

}