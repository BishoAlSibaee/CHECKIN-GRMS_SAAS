import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomForOrdersComponent } from './room-for-orders.component';

describe('RoomForOrdersComponent', () => {
  let component: RoomForOrdersComponent;
  let fixture: ComponentFixture<RoomForOrdersComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ RoomForOrdersComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(RoomForOrdersComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
