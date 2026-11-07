import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { AddFacilityTypeDialogComponent } from './add-facility-type-dialog.component';

describe('AddFacilityTypeDialogComponent', () => {
  let component: AddFacilityTypeDialogComponent;
  let fixture: ComponentFixture<AddFacilityTypeDialogComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ AddFacilityTypeDialogComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(AddFacilityTypeDialogComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
