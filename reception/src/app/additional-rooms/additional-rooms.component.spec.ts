import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { AdditionalRoomsComponent } from './additional-rooms.component';

describe('AdditionalRoomsComponent', () => {
  let component: AdditionalRoomsComponent;
  let fixture: ComponentFixture<AdditionalRoomsComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ AdditionalRoomsComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(AdditionalRoomsComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
