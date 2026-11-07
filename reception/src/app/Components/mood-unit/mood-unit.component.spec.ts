import { ComponentFixture, TestBed } from '@angular/core/testing';

import { MoodUnitComponent } from './mood-unit.component';

describe('MoodUnitComponent', () => {
  let component: MoodUnitComponent;
  let fixture: ComponentFixture<MoodUnitComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ MoodUnitComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(MoodUnitComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
