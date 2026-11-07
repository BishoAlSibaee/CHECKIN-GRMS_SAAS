import { ComponentFixture, TestBed } from '@angular/core/testing';

import { VacantButtonComponent } from './vacant-button.component';

describe('VacantButtonComponent', () => {
  let component: VacantButtonComponent;
  let fixture: ComponentFixture<VacantButtonComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ VacantButtonComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(VacantButtonComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
