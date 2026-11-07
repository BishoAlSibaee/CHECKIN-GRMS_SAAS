import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SuiteForSuitesComponent } from './suite-for-suites.component';

describe('SuiteForSuitesComponent', () => {
  let component: SuiteForSuitesComponent;
  let fixture: ComponentFixture<SuiteForSuitesComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SuiteForSuitesComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SuiteForSuitesComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
