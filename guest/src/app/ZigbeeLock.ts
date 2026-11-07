import { AppComponent } from "./app.component"

/**
 * Opens a door lock or a barrier through the server. The server keeps the account of the lock service of the hotel and signs the requests itself:
 * the app sends its own token (the server accepts only the locks of the rooms of the guest and the barriers of the parking) and the id of the lock.
 */
export class ZigbeeLock {

    private async post(route: string, fields: Record<string, string>): Promise<any> {
        let params = new FormData()
        for (const key of Object.keys(fields)) {
            params.append(key, fields[key])
        }
        let response = await fetch(AppComponent.apiUrlRoomsManagement + route, { method: 'POST', body: params, headers: AppComponent.authHeaders() })
        return response.json()
    }

    getTokenFromApi(): Promise<any> {
        return this.post("getTuyaToken", {})
    }

    getTicketId(token: string, lockId: string): Promise<any> {
        return this.post("getTuyaTicket", { token: token, device_id: lockId })
    }

    unlockWithoutPassword(lockId: string, ticketId: string, token: string): Promise<any> {
        return this.post("unlockWithoutPassword", { token: token, device_id: lockId, ticket_id: ticketId })
    }
}
