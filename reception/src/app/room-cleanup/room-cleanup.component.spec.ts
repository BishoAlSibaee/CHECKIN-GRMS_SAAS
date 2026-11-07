import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { RoomCleanupComponent } from './room-cleanup.component';

describe('RoomCleanupComponent', () => {
  let component: RoomCleanupComponent;
  let fixture: ComponentFixture<RoomCleanupComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ RoomCleanupComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(RoomCleanupComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
