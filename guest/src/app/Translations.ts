import { translation } from "./translation";

export class Translations {
    translations:translation[] = []

    constructor() {
        this.translations.push(new translation(1,"parking","Parking","المواقف"))
    }

    getTranslationByName(name:string):translation | null {
        for (let t of this.translations) {
            if (t.getName() === name) {
                return t
            }
        }

        return null
    }
}