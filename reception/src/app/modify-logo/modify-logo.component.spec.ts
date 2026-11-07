import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { ModifyLogoComponent } from './modify-logo.component';

describe('ModifyLogoComponent', () => {
  let component: ModifyLogoComponent;
  let fixture: ComponentFixture<ModifyLogoComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ ModifyLogoComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(ModifyLogoComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
