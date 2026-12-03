import { Injectable } from '@angular/core';
import { BehaviorSubject, Subject } from 'rxjs';

/**
 * The bottom navigation of the guest app (room-page) tells the room that is on the screen what to show:
 * the controls of the room, the services or the restaurants; the concierge opens the assistant.
 */
export type Section = 'room' | 'services' | 'dining';

@Injectable({ providedIn: 'root' })
export class NavService {
  readonly section$ = new BehaviorSubject<Section>('room');
  readonly concierge$ = new Subject<void>();
  // the first room that handles a concierge tap answers it (a booking with several rooms has several room components)
  private lastConcierge = 0;

  go(section: Section) {
    this.section$.next(section);
  }

  openConcierge() {
    this.lastConcierge = Date.now();
    this.concierge$.next();
  }

  // true for the first caller of a tap
  claimConcierge(): boolean {
    const mine = this.lastConcierge;
    if (mine === 0) { return false; }
    this.lastConcierge = 0;
    return true;
  }
}
