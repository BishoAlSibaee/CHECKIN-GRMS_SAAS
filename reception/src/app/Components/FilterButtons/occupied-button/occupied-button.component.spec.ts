import { ComponentFixture, TestBed } from '@angular/core/testing';

import { OccupiedButtonComponent } from './occupied-button.component';

describe('OccupiedButtonComponent', () => {
  let component: OccupiedButtonComponent;
  let fixture: ComponentFixture<OccupiedButtonComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ OccupiedButtonComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(OccupiedButtonComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
