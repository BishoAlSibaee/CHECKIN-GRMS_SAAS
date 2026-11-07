import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SmallRoomComponent } from './small-room.component';

describe('SmallRoomComponent', () => {
  let component: SmallRoomComponent;
  let fixture: ComponentFixture<SmallRoomComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ SmallRoomComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SmallRoomComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
