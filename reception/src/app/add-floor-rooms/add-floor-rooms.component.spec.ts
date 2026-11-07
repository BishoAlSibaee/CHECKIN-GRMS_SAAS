import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { AddFloorRoomsComponent } from './add-floor-rooms.component';

describe('AddFloorRoomsComponent', () => {
  let component: AddFloorRoomsComponent;
  let fixture: ComponentFixture<AddFloorRoomsComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ AddFloorRoomsComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(AddFloorRoomsComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
