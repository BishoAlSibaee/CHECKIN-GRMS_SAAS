import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { LaundryManagerComponent } from './laundry-manager.component';

describe('LaundryManagerComponent', () => {
  let component: LaundryManagerComponent;
  let fixture: ComponentFixture<LaundryManagerComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ LaundryManagerComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(LaundryManagerComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
