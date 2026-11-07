import { ComponentFixture, TestBed } from '@angular/core/testing';

import { EctendStayComponent } from './extend-stay.component';

describe('EctendStayComponent', () => {
  let component: EctendStayComponent;
  let fixture: ComponentFixture<EctendStayComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ EctendStayComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(EctendStayComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
