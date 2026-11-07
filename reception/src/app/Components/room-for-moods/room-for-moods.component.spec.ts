import { ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomForMoodsComponent } from './room-for-moods.component';

describe('RoomForMoodsComponent', () => {
  let component: RoomForMoodsComponent;
  let fixture: ComponentFixture<RoomForMoodsComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ RoomForMoodsComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(RoomForMoodsComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
