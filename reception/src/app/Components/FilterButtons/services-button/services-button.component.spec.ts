import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ServicesButtonComponent } from './services-button.component';

describe('ServicesButtonComponent', () => {
  let component: ServicesButtonComponent;
  let fixture: ComponentFixture<ServicesButtonComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ServicesButtonComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(ServicesButtonComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
