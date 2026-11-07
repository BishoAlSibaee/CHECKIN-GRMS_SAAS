import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomRestaurantComponent } from './room-restaurant.component';

describe('RoomRestaurantComponent', () => {
  let component: RoomRestaurantComponent;
  let fixture: ComponentFixture<RoomRestaurantComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ RoomRestaurantComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(RoomRestaurantComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
