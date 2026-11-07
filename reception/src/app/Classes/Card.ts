import { CardIssuer } from "./CardIssuer"

export class Card 
{
    action: string
    card_type: string
    checkin_time: string
    checkout_time: string
    room_number: string
    serial_number:string

    constructor(action: string, card_type: string, checkin_time: string, checkout_time: string, room_number: string, serial_number:string) {
        this.action = action;
        this.card_type = card_type;
        this.checkin_time = checkin_time;
        this.checkout_time = checkout_time;
        this.room_number = room_number;
        this.serial_number = serial_number;
    }
}