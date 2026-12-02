import { Injectable, Type } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, Subject } from 'rxjs';
import { take } from 'rxjs/operators';

export interface PageDialogConfig {
  data?: any
  // the heading of the page (English: the translation layer puts the Arabic)
  title?: string
}

export interface PendingForm {
  component: Type<any>
  config: PageDialogConfig
  closed: Subject<any>
  returnUrl: string
}

/**
 * Opens a form that used to be a dialog as a PAGE inside the shell (route /form): the same component, the same `MatDialogRef` / `MAT_DIALOG_DATA`
 * (FormPageComponent gives it a small stand-in), the same `afterClosed()`. Closing the form goes back to the page that opened it.
 * Note: the page that opened it is created again when the form closes (it loads its data in ngOnInit), so the result callback is for what must
 * be done at once; a list reloads itself.
 */
@Injectable({ providedIn: 'root' })
export class PageDialogService {

  pending: PendingForm | null = null

  constructor(private router: Router) { }

  open(component: Type<any>, config: PageDialogConfig = {}): { afterClosed(): Observable<any> } {
    const closed = new Subject<any>()
    this.pending = { component, config, closed, returnUrl: this.router.url }
    this.router.navigate(['form'])
    return { afterClosed: () => closed.asObservable().pipe(take(1)) }
  }

  // called by the form (through its stand-in dialog reference) when it closes
  finish(result?: any) {
    const p = this.pending
    this.pending = null
    if (p) {
      this.router.navigateByUrl(p.returnUrl).then(() => { p.closed.next(result); p.closed.complete() })
    } else {
      this.router.navigate(['mainPage'])
    }
  }
}
