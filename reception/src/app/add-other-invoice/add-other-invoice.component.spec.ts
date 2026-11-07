import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { AddOtherInvoiceComponent } from './add-other-invoice.component';

describe('AddOtherInvoiceComponent', () => {
  let component: AddOtherInvoiceComponent;
  let fixture: ComponentFixture<AddOtherInvoiceComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ AddOtherInvoiceComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(AddOtherInvoiceComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
