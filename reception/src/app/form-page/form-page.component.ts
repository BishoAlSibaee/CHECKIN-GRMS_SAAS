import { Component, ComponentRef, Injector, OnDestroy, OnInit, ViewChild, ViewContainerRef } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { Subject } from 'rxjs';
import { PageDialogService } from './page-dialog.service';

/** The page that hosts a form which used to be a dialog (see PageDialogService). */
@Component({
  selector: 'app-form-page',
  templateUrl: './form-page.component.html',
  styleUrls: ['./form-page.component.css']
})
export class FormPageComponent implements OnInit, OnDestroy {

  @ViewChild('host', { read: ViewContainerRef, static: true }) host!: ViewContainerRef
  title = ''
  private ref: ComponentRef<any> | null = null

  constructor(private pages: PageDialogService, private injector: Injector, private router: Router) { }

  ngOnInit(): void {
    const p = this.pages.pending
    if (!p) {
      // opened by hand (a refresh of the browser): nothing to show
      this.router.navigate(['mainPage'])
      return
    }
    this.title = p.config.title || ''
    const pages = this.pages
    const opened = new Subject<void>()
    // what the forms use of a dialog reference
    const standIn: any = {
      close: (result?: any) => pages.finish(result),
      afterClosed: () => p.closed.asObservable(),
      beforeClosed: () => p.closed.asObservable(),
      afterOpened: () => opened.asObservable(),
      updateSize: () => standIn, updatePosition: () => standIn, addPanelClass: () => standIn, removePanelClass: () => standIn,
      disableClose: false,
      id: 'form-page',
      _containerInstance: {},
    }
    const injector = Injector.create({
      providers: [
        { provide: MatDialogRef, useValue: standIn },
        { provide: MAT_DIALOG_DATA, useValue: p.config.data },
      ],
      parent: this.injector,
    })
    this.ref = this.host.createComponent(p.component, { injector })
    standIn.componentInstance = this.ref.instance
    opened.next()
  }

  ngOnDestroy(): void {
    this.ref?.destroy()
  }
}
