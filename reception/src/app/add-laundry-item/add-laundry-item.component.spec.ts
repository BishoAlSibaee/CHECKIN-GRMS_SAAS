import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { AddLaundryItemComponent } from './add-laundry-item.component';

describe('AddLaundryItemComponent', () => {
  let component: AddLaundryItemComponent;
  let fixture: ComponentFixture<AddLaundryItemComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ AddLaundryItemComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(AddLaundryItemComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
