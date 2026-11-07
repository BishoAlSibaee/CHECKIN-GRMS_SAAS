import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SelectMyCardIssuerComponent } from './select-my-card-issuer.component';

describe('SelectMyCardIssuerComponent', () => {
  let component: SelectMyCardIssuerComponent;
  let fixture: ComponentFixture<SelectMyCardIssuerComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ SelectMyCardIssuerComponent ]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SelectMyCardIssuerComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
