import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SuiteElementComponent } from './suite-element.component';

describe('SuiteElementComponent', () => {
  let component: SuiteElementComponent;
  let fixture: ComponentFixture<SuiteElementComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SuiteElementComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SuiteElementComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
