import { ComponentFixture, TestBed } from '@angular/core/testing';

import { PreparingRequiredButtonComponent } from './preparing-required-button.component';

describe('PreparingRequiredButtonComponent', () => {
  let component: PreparingRequiredButtonComponent;
  let fixture: ComponentFixture<PreparingRequiredButtonComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ PreparingRequiredButtonComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(PreparingRequiredButtonComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
